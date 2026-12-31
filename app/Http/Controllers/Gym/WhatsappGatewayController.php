<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveWhatsappGatewayRequest;
use App\Http\Requests\Gym\SendBulkMessageRequest;
use App\Jobs\SendLoggedMessage;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Support\BranchContext;
use App\Support\MessageCenter;
use App\Support\MessagingOptions;
use App\Support\UltraMsgWhatsapp;
use App\Support\WhatsappCloudApi;
use App\Support\WhatsappServer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * WhatsApp (Third Party): phones linked by QR code, either the gym's own phones on the platform's free WhatsApp
 * server (see WhatsappDeviceController) or the gym's own UltraMsg instance.
 */
class WhatsappGatewayController extends Controller
{
    private function account(BranchContext $context): MessagingAccount
    {
        return MessagingAccount::for($context->gymOrFail(), 'ultramsg', $context->loginBranch());
    }

    private function configured(MessagingAccount $account): bool
    {
        return $account->exists && $account->credential('token') !== null && filled($account->setting('instance_id'));
    }

    /**
     * Whether messages can go out: through the gym's own linked phones or its UltraMsg instance.
     */
    private function canSend(MessagingAccount $account): bool
    {
        return $account->usesOwnPhones() || $this->configured($account);
    }

    /**
     * The QR Manager: the instance credentials, whether the phone is linked, the QR code and a test message.
     */
    public function manager(BranchContext $context): View
    {
        $account = $this->account($context);
        $state = ['connected' => false, 'phone' => null, 'error' => null];
        if ($this->configured($account)) {
            try {
                $gateway = new UltraMsgWhatsapp($account);
                $status = $gateway->status();
                $state['connected'] = UltraMsgWhatsapp::connected($status);
                $state['error'] = $status->successful() ? null : UltraMsgWhatsapp::errorMessage($status);
                if ($state['connected']) {
                    $state['phone'] = strtok((string) $gateway->me()->json('id'), '@') ?: null;
                }
            } catch (ConnectionException) {
                $state['error'] = 'The WhatsApp gateway could not be reached. Try again in a moment.';
            }
        }

        return view('gym.whatsapp-gateway.manager', [
            'account' => $account, 'configured' => $this->configured($account), 'state' => $state,
            'ownPhones' => $account->exists ? $account->devices()->where('is_active', true)->count() : 0, 'freeAvailable' => WhatsappServer::available(),
        ]);
    }

    public function saveCredentials(SaveWhatsappGatewayRequest $request, BranchContext $context): RedirectResponse
    {
        $account = $this->account($context);
        if ($request->filled('token')) {
            $account->credentials = [...($account->credentials ?? []), 'token' => $request->validated('token')];
        }
        if (! $account->credential('token')) {
            return back()->withErrors(['token' => 'Enter the token of your UltraMsg instance.'])->withInput();
        }
        $account->settings = [...($account->settings ?? []), 'instance_id' => $request->validated('instance_id')];
        $account->save();

        return redirect()->route('gym.whatsapp-gateway.manager')->with('status', 'WhatsApp gateway saved. Scan the QR code to link your phone.');
    }

    /**
     * The QR code image, fetched by the server so the instance token never reaches the browser.
     */
    public function qr(BranchContext $context): Response
    {
        $account = $this->account($context);
        abort_unless($this->configured($account), 404);
        try {
            $image = (new UltraMsgWhatsapp($account))->qrImage();
        } catch (ConnectionException) {
            abort(503, 'The WhatsApp gateway could not be reached.');
        }
        abort_unless($image->successful() && str_starts_with((string) $image->header('Content-Type'), 'image/'), 404);

        return response($image->body(), 200, ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store']);
    }

    public function logout(BranchContext $context): RedirectResponse
    {
        $account = $this->account($context);
        abort_unless($this->configured($account), 404);
        try {
            $response = (new UltraMsgWhatsapp($account))->logout();
        } catch (ConnectionException) {
            return back()->withErrors(['token' => 'The WhatsApp gateway could not be reached.']);
        }

        return $response->successful() ? back()->with('status', 'WhatsApp logged out. Scan the QR code again to link a phone.') : back()->withErrors(['token' => UltraMsgWhatsapp::errorMessage($response)]);
    }

    public function test(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['country_code' => ['required', 'string', 'regex:/^\+?\d{1,4}$/'], 'mobile' => ['required', 'string', 'regex:/^[0-9\s-]{6,14}$/'], 'body' => ['required', 'string', 'max:1000']]);
        $account = $this->account($context);
        if (! $this->canSend($account)) {
            return back()->withErrors(['mobile' => 'Add a phone under Free WhatsApp Phones or save your UltraMsg instance before sending a test message.']);
        }
        $log = $context->gymOrFail()->messageLogs()->create([
            'branch_id' => $context->loginBranch()?->id, 'created_by' => $request->user()->id, 'channel' => 'whatsapp', 'provider' => 'ultramsg', 'source' => 'TEST',
            'recipient' => WhatsappCloudApi::normalizePhone(ltrim($data['country_code'], '+').preg_replace('/\D+/', '', $data['mobile'])), 'body' => $data['body'], 'status' => 'QUEUED',
        ]);
        SendLoggedMessage::dispatchSync($log);
        $log->refresh();

        return match ($log->status) {
            'SENT' => back()->with('status', 'Test message sent to '.$log->recipient.'.'),
            'QUEUED' => back()->with('status', 'Test message to '.$log->recipient.' is queued and goes out from your phone within a few minutes. See Messages History.'),
            default => back()->withErrors(['mobile' => 'The test message failed: '.$log->error]),
        };
    }

    public function settings(BranchContext $context): View
    {
        return view('gym.whatsapp-gateway.settings', ['settings' => MessagingOptions::withDefaults($this->account($context)->settings ?? [], true)]);
    }

    public function updateSettings(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'automations' => ['nullable', 'array'], 'automations.*' => ['string', 'distinct', Rule::in(array_keys(MessagingOptions::AUTOMATIONS))],
            'templates' => ['required', 'array'], ...collect(MessagingOptions::AUTOMATIONS)->mapWithKeys(fn (array $automation, string $key): array => ['templates.'.$key => ['required', 'string', 'max:1000']])->all(),
        ]);
        $account = $this->account($context);
        $account->credentials ??= [];
        $account->settings = [...($account->settings ?? []), 'automations' => array_values($data['automations'] ?? []), 'templates' => array_intersect_key($data['templates'], MessagingOptions::AUTOMATIONS)];
        $account->save();

        return redirect()->route('gym.whatsapp-gateway.settings')->with('status', 'WhatsApp settings saved.');
    }

    public function bulk(BranchContext $context): View
    {
        return view('gym.messaging.bulk', ['channel' => 'whatsapp', 'configured' => $this->canSend($this->account($context)), 'defaultTemplate' => null, 'selectedBranch' => $context->selected(), 'audiences' => MessageCenter::audiencesWithCounts($context->gymOrFail(), $context->inScope()->pluck('id'))]);
    }

    public function sendBulk(SendBulkMessageRequest $request, BranchContext $context): RedirectResponse
    {
        $gym = $context->gymOrFail();
        if (! $this->canSend($this->account($context))) {
            return back()->withErrors(['audience' => 'Link WhatsApp under Free WhatsApp Phones or in the QR Manager before sending messages.'])->withInput();
        }
        $recipients = $request->recipients();
        if ($recipients->isEmpty()) {
            return back()->withErrors([$request->validated('input_method') === 'manual' ? 'mobiles' : 'audience' => $request->validated('input_method') === 'manual' ? 'None of these is a valid mobile number.' : 'No one in this group has a mobile number.'])->withInput();
        }
        MessageCenter::queue($gym, 'whatsapp', 'BULK', $recipients, $request->validated('body'), [], $request->user());

        return redirect()->route('gym.whatsapp-gateway.history')->with('status', 'WhatsApp queued for '.$recipients->count().' '.str('number')->plural($recipients->count()).', one every '.MessageCenter::WHATSAPP_GAP_SECONDS.' seconds.');
    }

    public function history(Request $request, BranchContext $context): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(array_keys(MessageCenter::STATUSES))], 'source' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $gym = $context->gymOrFail();

        return view('gym.messaging.history', [
            'channel' => 'whatsapp', 'kind' => 'all', 'stats' => MessageCenter::stats($gym, 'whatsapp', 7), 'days' => 7,
            'logs' => MessageCenter::history($gym, 'whatsapp', $filters)->with(['client', 'device'])->latest('id')->paginate(25)->withQueryString(),
            'statusCounts' => MessageCenter::statusCounts($gym, 'whatsapp', $filters),
            'sources' => MessageCenter::visibleLogs(MessageLog::query()->where('gym_id', $gym->id)->where('channel', 'whatsapp'))->distinct()->orderBy('source')->pluck('source')->all(),
        ]);
    }

    public function resend(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(MessageCenter::RESEND_RULES);

        return redirect()->back()->with('status', MessageCenter::requeueFailed($context->gymOrFail(), 'whatsapp', $data['scope'], $data['ids'] ?? []).' failed messages queued again.');
    }
}
