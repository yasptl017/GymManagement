<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use App\Support\Scheduler;
use App\Support\WhatsappHostingWorker;
use App\Support\WhatsappServer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * How gyms' own phones send free WhatsApp: from this hosting (a cron worker) or a WhatsApp gateway server on a VPS.
 */
class WhatsappServerController extends Controller
{
    public function edit(): View
    {
        return view('admin.whatsapp-server', [
            'server' => MessagingAccount::for(null, WhatsappServer::PROVIDER),
            'mode' => WhatsappServer::mode(),
            'phones' => WhatsappDevice::query()->count(),
            'connectedPhones' => WhatsappDevice::query()->where('status', 'connected')->count(),
            'lastRun' => WhatsappHostingWorker::lastRun(),
            'workerRunning' => WhatsappHostingWorker::running(),
            'basePath' => base_path(),
            'schedulerLastRun' => Scheduler::lastRun(),
            'schedulerRunning' => Scheduler::running(),
            'queueConfigured' => Scheduler::queueConfigured(),
        ]);
    }

    /**
     * Choose how free WhatsApp is sent. A gateway server is saved only after it answers with the admin token.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in([WhatsappServer::MODE_HOSTING, WhatsappServer::MODE_SERVER])],
            'base_url' => ['exclude_unless:mode,'.WhatsappServer::MODE_SERVER, 'required', 'url:http,https', 'max:200'],
            'admin_token' => ['exclude_unless:mode,'.WhatsappServer::MODE_SERVER, 'nullable', 'string', 'max:200'],
        ]);
        $server = MessagingAccount::for(null, WhatsappServer::PROVIDER);
        $server->credentials ??= [];
        if ($data['mode'] === WhatsappServer::MODE_HOSTING) {
            $server->settings = [...($server->settings ?? []), 'mode' => WhatsappServer::MODE_HOSTING];
            $server->save();

            return redirect()->route('admin.whatsapp-server.edit')->with('status', 'Free WhatsApp now sends from this hosting. Add the cron job below if you have not yet.');
        }
        if (filled($data['admin_token'] ?? null)) {
            $server->credentials = ['admin_token' => $data['admin_token']];
        }
        if (! $server->credential('admin_token')) {
            return back()->withErrors(['admin_token' => 'Enter the admin token of the WhatsApp server.'])->withInput($request->except('admin_token'));
        }
        $server->settings = [...($server->settings ?? []), 'mode' => WhatsappServer::MODE_SERVER, 'base_url' => rtrim($data['base_url'], '/')];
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
