<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use App\Support\BranchContext;
use App\Support\WhatsappServer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Free WhatsApp: the gym's own phones linked by QR code to the platform's WhatsApp server, each with a daily limit,
 * so messages switch to the next phone once one has sent its share for the day.
 */
class WhatsappDeviceController extends Controller
{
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
     * The linked phones with their live status, today's use and a QR code for those not linked yet.
     */
    public function index(BranchContext $context): View
    {
        $account = $this->account($context);
        $server = WhatsappServer::configured();
        $devices = $account->exists ? $account->devices()->orderBy('id')->get() : collect();
        $serverError = null;
        if ($server !== null) {
            foreach ($devices as $device) {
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
            'available' => $server !== null, 'devices' => $devices, 'serverError' => $serverError,
            'canAdd' => $devices->count() < WhatsappDevice::MAX_PER_ACCOUNT,
            'todayTotal' => $devices->where('is_active', true)->sum(fn (WhatsappDevice $device): int => $device->sentToday()),
            'todayLimit' => $devices->where('is_active', true)->sum('daily_limit'),
        ]);
    }

    /**
     * Add a phone: create its user on the server, then show its QR code to scan.
     */
    public function store(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'daily_limit' => ['required', 'integer', 'min:1', 'max:1000']]);
        $server = $this->server();
        $account = $this->account($context);
        if ($account->exists && $account->devices()->count() >= WhatsappDevice::MAX_PER_ACCOUNT) {
            return back()->withErrors(['name' => 'You can link up to '.WhatsappDevice::MAX_PER_ACCOUNT.' phones.']);
        }
        $device = new WhatsappDevice(['name' => $data['name'], 'daily_limit' => $data['daily_limit'], 'is_active' => true]);
        $device->token = Str::random(48);
        try {
            $response = $server->createUser('gym'.$context->gymOrFail()->id.'-'.Str::lower(Str::random(10)), $device->token);
        } catch (ConnectionException) {
            return back()->withErrors(['name' => 'The WhatsApp server could not be reached. Try again in a moment.'])->withInput();
        }
        if (! WhatsappServer::ok($response)) {
            return back()->withErrors(['name' => 'The phone could not be added: '.WhatsappServer::errorMessage($response)])->withInput();
        }
        if (! $account->exists) {
            $account->credentials ??= [];
            $account->save();
        }
        $device->gateway_user_id = filled($response->json('data.id')) ? (string) $response->json('data.id') : null;
        $account->devices()->save($device);

        return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', $device->name.' added. Scan its QR code with WhatsApp › Linked Devices.');
    }

    public function update(Request $request, BranchContext $context, WhatsappDevice $whatsappDevice): RedirectResponse
    {
        $device = $this->device($context, $whatsappDevice);
        $data = $request->validate(['name' => ['required', 'string', 'max:60'], 'daily_limit' => ['required', 'integer', 'min:1', 'max:1000'], 'is_active' => ['required', 'boolean']]);
        $device->update($data);

        return redirect()->route('gym.whatsapp-gateway.devices.index')->with('status', $device->name.' saved.');
    }

    /**
     * The phone's QR code, fetched by the server so the phone's token never reaches the browser.
     */
    public function qr(BranchContext $context, WhatsappDevice $whatsappDevice): Response
    {
        $device = $this->device($context, $whatsappDevice);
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
        try {
            $this->server()->logout($device);
        } catch (ConnectionException) {
            return back()->withErrors(['name' => 'The WhatsApp server could not be reached.']);
        }
        $device->forceFill(['status' => 'pending', 'phone' => null])->save();

        return back()->with('status', $device->name.' logged out. Scan its QR code to link a phone again.');
    }

    /**
     * Remove the phone here and on the server.
     */
    public function destroy(BranchContext $context, WhatsappDevice $whatsappDevice): RedirectResponse
    {
        $device = $this->device($context, $whatsappDevice);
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
