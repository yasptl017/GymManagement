<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use App\Support\BranchContext;
use App\Support\WhatsappHostingWorker;
use App\Support\WhatsappServer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Free WhatsApp: the gym's own phones, each with a daily limit, so messages switch to the next phone once one has
 * sent its share for the day. On this hosting a phone links with a pairing code the cron worker fetches; with a
 * gateway server it links by QR code.
 */
class WhatsappDeviceController extends Controller
{
    /** @var list<string> */
    private const array NUMBER_RULES = ['required', 'string', 'regex:/^\+?[0-9\s-]{10,20}$/'];

    private function account(BranchContext $context): MessagingAccount
    {
        return MessagingAccount::for($context->gymOrFail(), 'ultramsg', $context->loginBranch());
    }

    /**
     * The phone, which must belong to the signed-in gym or branch login.
     */
    private function device(BranchContext $context, WhatsappDevice $whatsappDevice): WhatsappDevice
    {
        $account = $this->account($context);
        abort_unless($account->exists && $whatsappDevice->messaging_account_id === $account->id, 404);

        return $whatsappDevice;
    }

    private function server(): WhatsappServer
    {
        $server = WhatsappServer::configured();
        abort_if($server === null, 404);

        return $server;
    }

    /**
     * A WhatsApp number as digits with the country code, e.g. "+91 98765-43210" gives 919876543210.
     */
    private static function digits(string $number): string
    {
        return (string) preg_replace('/\D+/', '', $number);
    }

    /**
     * The linked phones with their status and today's use, and how to link another.
     */
    public function index(BranchContext $context): View
    {
        $account = $this->account($context);
        $mode = WhatsappServer::mode();
        $server = WhatsappServer::configured();
        $devices = $account->exists ? $account->devices()->orderBy('id')->get() : collect();
        $serverError = null;
        if ($server !== null) {
            foreach ($devices->reject(fn (WhatsappDevice $device): bool => $device->onHosting()) as $device) {
                try {
                    $status = $server->status($device);
                } catch (ConnectionException) {
                    $serverError = 'The WhatsApp server could not be reached, so the phones\' status may be out of date.';
                    break;
                }
                $linked = WhatsappServer::loggedIn($status);
                $device->forceFill([
                    'status' => $linked ? 'connected' : ($device->status === 'connected' ? 'disconnected' : $device->status),
                    'phone' => $linked ? (WhatsappServer::linkedPhone($status) ?? $device->phone) : $device->phone,
                    'last_checked_at' => now(),
                ])->save();
            }
        }

        return view('gym.whatsapp-gateway.devices', [
            'available' => WhatsappServer::available(), 'onHosting' => $mode === WhatsappServer::MODE_HOSTING,
            'devices' => $devices, 'serverError' => $serverError, 'workerRunning' => WhatsappHostingWorker::running(),
            'waiting' => $account->exists && $mode === WhatsappServer::MODE_HOSTING ? WhatsappHostingWorker::claimable($account)->count() : 0,
            'busy' => $devices->contains(fn (WhatsappDevice $device): bool => $device->isWaitingForCode() || $device->pairingCodeValid() !== null || $device->pending_action !== null),
            'canAdd' => $devices->count() < WhatsappDevice::MAX_PER_ACCOUNT,
            'todayTotal' => $devices->where('is_active', true)->sum(fn (WhatsappDevice $device): int => $device->sentToday()),
            'todayLimit' => $devices->where('is_active', true)->sum('daily_limit'),
        ]);
    }

    /**
     * Add a phone: on this hosting ask the worker for its pairing code; with a server create its user there and
     * show its QR code.
     */
    public function store(Request $request, BranchContext $context): RedirectResponse
    {
        abort_unless(WhatsappServer::available(), 404);
        $onHosting = WhatsappServer::mode() === WhatsappServer::MODE_HOSTING;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'], 'daily_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            ...($onHosting ? ['whatsapp_number' => self::NUMBER_RULES] : []),
        ], ['whatsapp_number.regex' => 'Enter the WhatsApp number with its country code, e.g. 919876543210.']);
        $account = $this->account($context);
        if ($account->exists && $account->devices()->count() >= WhatsappDevice::MAX_PER_ACCOUNT) {
            return back()->withErrors(['name' => 'You can link up to '.WhatsappDevice::MAX_PER_ACCOUNT.' phones.']);
        }
        $device = new WhatsappDevice(['name' => $data['name'], 'daily_limit' => $data['daily_limit'], 'is_active' => true]);
        $device->token = Str::random(48);
        if ($onHosting) {
            $number = self::digits($data['whatsapp_number']);
            if (strlen($number) < 10 || strlen($number) > 15) {
                return back()->withErrors(['whatsapp_number' => 'Enter the WhatsApp number with its country code, e.g. 919876543210.'])->withInput();
            }
            $device->forceFill(['driver' => WhatsappServer::MODE_HOSTING, 'pairing_phone' => $number, 'pairing_requested_at' => now()]);
        } else {
            try {
                $response = $this->server()->createUser('gym'.$context->gymOrFail()->id.'-'.Str::lower(Str::random(10)), $device->token);
            } catch (ConnectionException) {
                return back()->withErrors(['name' => 'The WhatsApp server could not be reached. Try again in a moment.'])->withInput();
            }
            if (! WhatsappServer::ok($response)) {
                return back()->withErrors(['name' => 'The phone could not be added: '.WhatsappServer::errorMessage($response)])->withInput();
            }
            $device->forceFill(['driver' => WhatsappServer::MODE_SERVER, 'gateway_user_id' => filled($response->json('data.id')) ? (string) $response->json('data.id') : null]);
        }
        if (! $account->exists) {
            $account->credentials ??= [];
            $account->save();
        }
        $account->devices()->save($device);

        return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', $onHosting
            ? $device->name.' added. Its pairing code appears here within a minute.'
            : $device->name.' added. Scan its QR code with WhatsApp › Linked Devices.');
    }

    public function update(Request $request, BranchContext $context, WhatsappDevice $whatsappDevice): RedirectResponse
    {
        $device = $this->device($context, $whatsappDevice);
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'daily_limit' => ['required', 'integer', 'min:1', 'max:1000'], 'is_active' => ['required', 'boolean']]);
        $device->update($data);

        return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', $device->name.' saved.');
    }

    /**
     * Ask for a new pairing code for a phone on this hosting that is not linked, optionally for another number.
     */
    public function pair(Request $request, BranchContext $context, WhatsappDevice $whatsappDevice): RedirectResponse
    {
        $device = $this->device($context, $whatsappDevice);
        abort_unless($device->onHosting() && WhatsappServer::mode() === WhatsappServer::MODE_HOSTING, 404);
        if ($device->status === 'connected' || $device->pending_action !== null) {
            return back()->withErrors(['name' => $device->name.' is already linked. Log it out first to link another number.']);
        }
        $data = $request->validate(['whatsapp_number' => self::NUMBER_RULES], ['whatsapp_number.regex' => 'Enter the WhatsApp number with its country code, e.g. 919876543210.']);
        $device->forceFill(['pairing_phone' => self::digits($data['whatsapp_number']), 'pairing_requested_at' => now(), 'pairing_code' => null, 'pairing_code_at' => null, 'pairing_error' => null])->save();

        return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', 'A new pairing code for '.$device->name.' appears here within a minute.');
    }

    /**
     * A server phone's QR code, fetched by the server so the phone's token never reaches the browser.
     */
    public function qr(BranchContext $context, WhatsappDevice $whatsappDevice): Response
    {
        $device = $this->device($context, $whatsappDevice);
        abort_if($device->onHosting(), 404);
        $server = $this->server();
        try {
            $server->connect($device);
            $png = WhatsappServer::qrPng($server->qr($device));
        } catch (ConnectionException) {
            abort(503, 'The WhatsApp server could not be reached.');
        }
        abort_if($png === null, 404);

        return response($png, 200, ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store']);
    }

    public function logout(BranchContext $context, WhatsappDevice $whatsappDevice): RedirectResponse
    {
        $device = $this->device($context, $whatsappDevice);
        if ($device->onHosting()) {
            $device->forceFill(['pending_action' => 'logout'])->save();

            return back()->with('status', $device->name.' logs out within a minute.');
        }
        try {
            $this->server()->logout($device);
        } catch (ConnectionException) {
            return back()->withErrors(['name' => 'The WhatsApp server could not be reached.']);
        }
        $device->forceFill(['status' => 'pending', 'phone' => null])->save();

        return back()->with('status', $device->name.' logged out. Scan its QR code to link a phone again.');
    }

    /**
     * Remove the phone here and log it out of WhatsApp: straight away with a server, by the worker on this hosting.
     */
    public function destroy(BranchContext $context, WhatsappDevice $whatsappDevice): RedirectResponse
    {
        $device = $this->device($context, $whatsappDevice);
        if ($device->onHosting()) {
            $everLinked = $device->status !== 'pending' || $device->pairing_code_at !== null || $device->isWaitingForCode();
            if ($everLinked && WhatsappHostingWorker::running()) {
                $device->forceFill(['pending_action' => 'remove', 'is_active' => false])->save();

                return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', $device->name.' is logged out and removed within a minute.');
            }
            $device->delete();

            return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', $device->name.' removed.');
        }
        $server = WhatsappServer::configured();
        if ($server !== null) {
            try {
                $server->logout($device);
                if ($device->gateway_user_id !== null) {
                    $server->deleteUser($device->gateway_user_id);
                }
            } catch (ConnectionException) {
                // The phone is removed here even when the server is down; it can be cleaned up there later.
            }
        }
        $device->delete();

        return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', $device->name.' removed.');
    }
}
