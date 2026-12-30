<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use App\Support\WhatsappServer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The super admin's own WhatsApp gateway server (wuzapi on a VPS), which gyms link their phones to for free.
 */
class WhatsappServerController extends Controller
{
    public function edit(): View
    {
        return view('admin.whatsapp-server', [
            'server' => MessagingAccount::for(null, WhatsappServer::PROVIDER),
            'phones' => WhatsappDevice::query()->count(),
            'connectedPhones' => WhatsappDevice::query()->where('status', 'connected')->count(),
        ]);
    }

    /**
     * Save the server after checking that it answers with the admin token.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'base_url' => ['required', 'url:http,https', 'max:200'],
            'admin_token' => ['nullable', 'string', 'max:200'],
        ]);
        $server = MessagingAccount::for(null, WhatsappServer::PROVIDER);
        if (filled($data['admin_token'] ?? null)) {
            $server->credentials = ['admin_token' => $data['admin_token']];
        }
        if (! $server->credential('admin_token')) {
            return back()->withErrors(['admin_token' => 'Enter the admin token of the WhatsApp server.'])->withInput($request->except('admin_token'));
        }
        $server->settings = ['base_url' => rtrim($data['base_url'], '/')];
        try {
            $response = (new WhatsappServer($server))->users();
        } catch (ConnectionException) {
            return back()->withErrors(['base_url' => 'The WhatsApp server could not be reached at this address.'])->withInput($request->except('admin_token'));
        }
        if (! WhatsappServer::ok($response)) {
            return back()->withErrors(['admin_token' => 'The server refused the admin token: '.WhatsappServer::errorMessage($response)])->withInput($request->except('admin_token'));
        }
        $server->verified_at = now();
        $server->save();

        return redirect()->route('admin.whatsapp-server.edit')->with('status', 'WhatsApp server connected. Gyms can now link their phones for free.');
    }
}
