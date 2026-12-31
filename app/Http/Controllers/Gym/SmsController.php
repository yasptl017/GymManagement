<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveSmsSettingsRequest;
use App\Http\Requests\Gym\SendBulkMessageRequest;
use App\Jobs\SendLoggedMessage;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Support\BranchContext;
use App\Support\MessageCenter;
use App\Support\MessagingOptions;
use App\Support\Msg91Sms;
use App\Support\WhatsappCloudApi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * DLT SMS through the gym's own MSG91 account: balance, settings, bulk campaigns and history.
 */
class SmsController extends Controller
{
    /** @var array<string, string> */
    public const array TEMPLATE_ROUTES = ['promotional' => 'Promotional', 'transactional' => 'Transactional'];

    /** How many templates the SMS Template list holds. */
    public const int MAX_TEMPLATES = 50;

    private function account(BranchContext $context): MessagingAccount
    {
        return MessagingAccount::for($context->gymOrFail(), 'msg91', $context->loginBranch());
    }

    public function balance(BranchContext $context): View
    {
        $account = $this->account($context);
        $balance = null;
        $error = null;
        if ($account->credential('auth_key')) {
            try {
                $response = (new Msg91Sms($account))->balance();
                $body = trim($response->body());
                $response->successful() && is_numeric($body) ? $balance = (float) $body : $error = Msg91Sms::errorMessage($response);
            } catch (ConnectionException) {
                $error = 'MSG91 could not be reached. Try again in a moment.';
            }
        }

        return view('gym.sms.balance', ['account' => $account, 'balance' => $balance, 'error' => $error, 'stats' => MessageCenter::stats($context->gymOrFail(), 'sms', 30)]);
    }

    public function settings(BranchContext $context): View
    {
        $account = $this->account($context);

        return view('gym.sms.settings', ['account' => $account, 'settings' => MessagingOptions::withDefaults($account->settings ?? [], false)]);
    }

    public function updateSettings(SaveSmsSettingsRequest $request, BranchContext $context): RedirectResponse
    {
        $account = $this->account($context);
        if ($request->filled('auth_key')) {
            $account->credentials = [...($account->credentials ?? []), 'auth_key' => $request->validated('auth_key')];
        }
        if (! $account->credential('auth_key')) {
            throw ValidationException::withMessages(['auth_key' => 'Enter the auth key of your MSG91 account.']);
        }
        $account->settings = [
            'library' => $account->setting('library') ?? [],
            'sender_id' => $request->validated('sender_id'),
            'dlt_entity_id' => $request->validated('dlt_entity_id'),
            'automations' => array_values($request->validated('automations', [])),
            'templates' => array_filter($request->validated('templates', []), fn (?string $id): bool => filled($id)),
        ];
        $account->save();

        return redirect()->route('gym.sms.settings')->with('status', 'SMS settings saved.');
    }

    /**
     * Save a DLT template to the SMS Template list, so Send Bulk Messages can pick it.
     */
    public function storeTemplate(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'template_name' => ['required', 'string', 'max:80'],
            'template_route' => ['required', Rule::in(array_keys(self::TEMPLATE_ROUTES))],
            'template_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
            'template_body' => ['required', 'string', 'max:1000'],
        ], ['template_id.regex' => 'MSG91 template IDs have only letters and digits.']);
        $account = $this->account($context);
        $library = $account->setting('library') ?? [];
        abort_if(count($library) >= self::MAX_TEMPLATES, 422, 'The template list is full.');
        $library[(string) Str::uuid()] = ['name' => $data['template_name'], 'route' => $data['template_route'], 'template_id' => $data['template_id'], 'body' => $data['template_body']];
        $account->settings = [...($account->settings ?? []), 'library' => $library];
        $account->save();

        return redirect()->route('gym.sms.settings')->with('status', 'SMS template saved.');
    }

    /**
     * Take a template off the SMS Template list.
     */
    public function destroyTemplate(string $template, BranchContext $context): RedirectResponse
    {
        $account = $this->account($context);
        $library = $account->setting('library') ?? [];
        abort_unless(isset($library[$template]), 404);
        unset($library[$template]);
        $account->settings = [...($account->settings ?? []), 'library' => $library];
        $account->save();

        return redirect()->route('gym.sms.settings')->with('status', 'SMS template removed.');
    }

    /**
     * Sends one DLT template to a number straight away, to check the account and template.
     */
    public function test(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['mobile' => ['required', 'string', 'regex:/^\+?[0-9\s-]{10,16}$/'], 'template_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/']]);
        $account = $this->account($context);
        if (! $account->exists || ! $account->credential('auth_key')) {
            return back()->withErrors(['mobile' => 'Save your MSG91 settings before sending a test SMS.']);
        }
        $log = $context->gymOrFail()->messageLogs()->create([
            'branch_id' => $context->loginBranch()?->id, 'created_by' => $request->user()->id, 'channel' => 'sms', 'provider' => 'msg91', 'source' => 'TEST',
            'recipient' => WhatsappCloudApi::normalizePhone($data['mobile']), 'body' => 'Test of template '.$data['template_id'],
            'payload' => ['template_id' => $data['template_id'], 'variables' => ['name' => $request->user()->name]], 'status' => 'QUEUED', 'credits' => 1,
        ]);
        SendLoggedMessage::dispatchSync($log);
        $log->refresh();

        return $log->status === 'SENT'
            ? back()->with('status', 'Test SMS sent to '.$log->recipient.'.')
            : back()->withErrors(['mobile' => 'The test SMS failed: '.$log->error]);
    }

    public function bulk(BranchContext $context): View
    {
        $account = $this->account($context);

        return view('gym.messaging.bulk', [
            'channel' => 'sms', 'configured' => $account->exists && $account->credential('auth_key') !== null,
            'defaultTemplate' => $account->setting('templates')['bulk'] ?? null, 'selectedBranch' => $context->selected(),
            'library' => $account->setting('library') ?? [],
            'audiences' => MessageCenter::audiencesWithCounts($context->gymOrFail(), $context->inScope()->pluck('id')),
        ]);
    }

    public function sendBulk(SendBulkMessageRequest $request, BranchContext $context): RedirectResponse
    {
        $gym = $context->gymOrFail();
        $account = $this->account($context);
        if (! $account->exists || ! $account->credential('auth_key')) {
            return back()->withErrors(['audience' => 'Save your MSG91 settings before sending SMS.'])->withInput();
        }
        $recipients = $request->recipients();
        if ($recipients->isEmpty()) {
            return back()->withErrors([$request->validated('input_method') === 'manual' ? 'mobiles' : 'audience' => $request->validated('input_method') === 'manual' ? 'None of these is a valid mobile number.' : 'No one in this group has a mobile number.'])->withInput();
        }
        $variables = array_filter($request->validated('variables', []), fn (?string $value): bool => filled($value));
        MessageCenter::queue($gym, 'sms', 'BULK', $recipients, $request->validated('body'), ['template_id' => $request->validated('template_id'), 'variables' => $variables], $request->user(),
            fn (array $person): array => ['variables' => ['name' => strtok($person['name'], ' ') ?: $person['name']]]);

        return redirect()->route('gym.sms.campaigns')->with('status', 'SMS queued for '.$recipients->count().' '.str('number')->plural($recipients->count()).'.');
    }

    public function history(Request $request, BranchContext $context): View
    {
        return $this->historyPage($request, $context, 'transactional');
    }

    /**
     * Bulk campaigns, one row per send with its delivery counts; a campaign opens as its messages.
     */
    public function campaigns(Request $request, BranchContext $context): View
    {
        if ($request->filled('batch')) {
            return $this->historyPage($request, $context, 'bulk');
        }
        $gym = $context->gymOrFail();
        $campaigns = MessageCenter::visibleLogs(MessageLog::query()->where('gym_id', $gym->id)->where('channel', 'sms')->where('source', 'BULK'))
            ->selectRaw("batch, min(created_at) as sent_at, max(body) as body, count(*) as total, sum(case when status = 'SENT' then 1 else 0 end) as sent, sum(case when status = 'FAILED' then 1 else 0 end) as failed, sum(credits) as credits")
            ->groupBy('batch')->orderByDesc('sent_at')->paginate(25);

        return view('gym.sms.campaigns', ['campaigns' => $campaigns]);
    }

    private function historyPage(Request $request, BranchContext $context, string $kind): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(array_keys(MessageCenter::STATUSES))], 'source' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'batch' => ['nullable', 'uuid'],
        ]);
        $gym = $context->gymOrFail();

        return view('gym.messaging.history', [
            'channel' => 'sms', 'kind' => $kind, 'stats' => MessageCenter::stats($gym, 'sms', 30), 'days' => 30,
            'logs' => MessageCenter::history($gym, 'sms', [...$filters, 'batches' => $kind])->with('client')->latest('id')->paginate(25)->withQueryString(),
            'statusCounts' => MessageCenter::statusCounts($gym, 'sms', [...$filters, 'batches' => $kind]),
            'sources' => MessageCenter::visibleLogs(MessageLog::query()->where('gym_id', $gym->id)->where('channel', 'sms'))->distinct()->orderBy('source')->pluck('source')->all(),
        ]);
    }

    public function resend(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(MessageCenter::RESEND_RULES);

        return redirect()->back()->with('status', MessageCenter::requeueFailed($context->gymOrFail(), 'sms', $data['scope'], $data['ids'] ?? []).' failed SMS queued again.');
    }

    public function help(): View
    {
        return view('gym.sms.help');
    }
}
