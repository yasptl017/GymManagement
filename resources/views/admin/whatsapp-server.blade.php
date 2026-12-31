@php
    use App\Support\WhatsappServer;

    $chosen = old('mode', $mode ?? WhatsappServer::MODE_HOSTING);
    $nodePath = '/opt/alt/alt-nodejs22/root/usr/bin/node';
    $cronCommand = $nodePath.' '.$basePath.'/whatsapp-worker/worker.mjs --php=/usr/bin/php >> '.$basePath.'/storage/logs/whatsapp-worker.log 2>&1';
    $codeClass = 'block overflow-x-auto rounded-lg bg-slate-900 px-4 py-3 font-mono text-xs leading-relaxed whitespace-pre text-slate-100';
@endphp
<x-layouts.admin title="WhatsApp Server">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">Free WhatsApp Sending</h1><p class="mt-1 text-sm text-slate-500">Gyms link their own phones under Free WhatsApp Phones and send with no per-message charges.</p></div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')

    @php($schedulerCron = \App\Support\Scheduler::cronCommand())
    <section @class(['rounded-xl border p-5', 'border-emerald-200 bg-emerald-50' => $schedulerRunning && $queueConfigured, 'border-rose-200 bg-rose-50' => ! ($schedulerRunning && $queueConfigured)]) id="scheduler">
        <h2 class="font-semibold text-slate-900">Background jobs (required for SMS, WhatsApp, email and automatic messages)</h2>
        @unless ($queueConfigured)
            <p class="mt-2 text-sm font-medium text-rose-700" role="alert">QUEUE_CONNECTION in the .env file is set to "{{ config('queue.default') }}", which does not exist, so sending messages fails. Change it to <code>QUEUE_CONNECTION=database</code> and run <code>php artisan config:cache</code>.</p>
        @endunless
        <p @class(['mt-2 text-sm', 'text-emerald-700' => $schedulerRunning, 'text-rose-700' => ! $schedulerRunning])>{{ $schedulerLastRun ? 'The scheduler last ran '.$schedulerLastRun->diffForHumans().'.' : 'The scheduler has not run yet.' }}@unless ($schedulerRunning) Add the cron job below.@endunless</p>
        <p class="mt-3 text-sm text-slate-700">In hPanel › Advanced › Cron Jobs, add a <strong>Custom</strong> job that runs <strong>every minute</strong>:</p>
        <span class="mt-2 flex items-start gap-2">
            <code class="{{ $codeClass }} min-w-0 flex-1">{{ $schedulerCron }}</code>
            <button type="button" data-copy="{{ $schedulerCron }}" class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"><span data-copy-label>Copy</span></button>
        </span>
        <p class="mt-1 text-xs text-slate-500">It sends queued SMS, UltraMsg WhatsApp and email every minute, the automatic messages every hour and syncs the biometric devices every night. If this box stays red, open storage/logs/scheduler.log on the hosting to see why.</p>
    </section>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Sending from</p>
            <p class="mt-1 text-lg font-semibold text-slate-900">{{ match ($mode) { WhatsappServer::MODE_HOSTING => 'This hosting (cron)', WhatsappServer::MODE_SERVER => 'Own server (VPS)', default => 'Not set up' } }}</p>
            @if ($mode === WhatsappServer::MODE_HOSTING)
                <p @class(['mt-1 text-sm', 'text-emerald-700' => $workerRunning, 'text-rose-600' => ! $workerRunning])>{{ $lastRun ? 'Worker last ran '.$lastRun->diffForHumans().'.' : 'The worker has not run yet.' }}@unless ($workerRunning) Check the cron job.@endunless</p>
            @endif
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Phones added by gyms</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $phones }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Phones linked</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $connectedPhones }}</p></div>
    </div>

    <form method="POST" action="{{ route('admin.whatsapp-server.update') }}" class="flex flex-col gap-4">
        @csrf @method('PUT')
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">How should messages be sent?</h2>
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                <label class="flex cursor-pointer gap-3 rounded-lg border border-slate-200 p-4 has-checked:border-indigo-500 has-checked:bg-indigo-50">
                    <input type="radio" name="mode" value="{{ WhatsappServer::MODE_HOSTING }}" @checked($chosen === WhatsappServer::MODE_HOSTING) class="mt-1 size-4 accent-indigo-600">
                    <span><span class="block font-medium text-slate-900">This hosting (recommended)</span><span class="block text-sm text-slate-500">Free. A small Node.js worker runs from a cron job every minute. Phones link with an 8-character pairing code. Messages go out within a few minutes.</span></span>
                </label>
                <label class="flex cursor-pointer gap-3 rounded-lg border border-slate-200 p-4 has-checked:border-indigo-500 has-checked:bg-indigo-50">
                    <input type="radio" name="mode" value="{{ WhatsappServer::MODE_SERVER }}" @checked($chosen === WhatsappServer::MODE_SERVER) class="mt-1 size-4 accent-indigo-600">
                    <span><span class="block font-medium text-slate-900">Own server (VPS)</span><span class="block text-sm text-slate-500">A wuzapi server that stays connected all day. Phones link by QR code and messages go out straight away.</span></span>
                </label>
            </div>
        </section>

        <div data-show-if="mode={{ WhatsappServer::MODE_SERVER }}">
            <x-form.section title="Server" description="The admin token is stored encrypted and never shown again." icon="settings">
                <x-form.input name="base_url" label="Server Address" type="url" :value="$server->setting('base_url')" maxlength="200" placeholder="https://wa.yourdomain.com" />
                <x-form.input name="admin_token" label="Admin Token" type="password" autocomplete="off" :value="null" maxlength="200" :placeholder="$server->masked('admin_token') ?? 'Paste WUZAPI_ADMIN_TOKEN'" :hint="$server->credential('admin_token') ? 'Saved. Leave empty to keep it.' : null" />
            </x-form.section>
        </div>

        <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button></div>
    </form>

    <section data-show-if="mode={{ WhatsappServer::MODE_HOSTING }}" class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
        <h2 class="font-semibold text-slate-900">Set up on this hosting (one time)</h2>
        <ol class="mt-3 list-inside list-decimal space-y-4">
            <li>
                Open SSH (hPanel › Advanced › SSH Access) and install the worker's packages:
                <code class="{{ $codeClass }} mt-2">export PATH=/opt/alt/alt-nodejs22/root/usr/bin:$PATH
cd {{ $basePath }}/whatsapp-worker
npm ci --omit=dev</code>
                <span class="mt-1 block text-xs text-slate-500">Run <code>npm ci --omit=dev</code> again whenever whatsapp-worker/package-lock.json changes after a git pull.</span>
            </li>
            <li>
                In hPanel › Advanced › Cron Jobs, add a <strong>Custom</strong> job that runs <strong>every minute</strong> with this command:
                <span class="mt-2 flex items-start gap-2">
                    <code class="{{ $codeClass }} min-w-0 flex-1">{{ $cronCommand }}</code>
                    <button type="button" data-copy="{{ $cronCommand }}" class="shrink-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"><span data-copy-label>Copy</span></button>
                </span>
                <span class="mt-1 block text-xs text-slate-500">This is a second cron job, next to the background jobs one at the top of this page. If your Node.js or PHP is elsewhere, change the two paths.</span>
            </li>
            <li>Choose <strong>This hosting</strong> above and save. Within a minute the box at the top shows when the worker last ran.</li>
            <li>Gyms can now open Notifications › WhatsApp (Third Party) › <strong>Free WhatsApp Phones</strong> to link their phones.</li>
        </ol>
        <p class="mt-4 text-xs text-slate-500">The phones' WhatsApp logins are saved in whatsapp-worker/sessions on the hosting. That folder is never served to browsers and is not in git. Don't delete it, or every phone must be linked again. The worker writes what it does to storage/logs/whatsapp-worker.log.</p>
    </section>

    <section data-show-if="mode={{ WhatsappServer::MODE_SERVER }}" class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
        <h2 class="mb-2 font-semibold text-slate-900">Set up a server</h2>
        <ol class="list-inside list-decimal space-y-1">
            <li>Take a small Linux VPS (1 GB RAM is enough).</li>
            <li>Install Docker, then run the free, open-source <a href="https://github.com/asternic/wuzapi" target="_blank" rel="noopener noreferrer" class="font-medium text-indigo-600">wuzapi</a> server with a long random <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-800">WUZAPI_ADMIN_TOKEN</code>.</li>
            <li>Point a sub-domain (e.g. wa.yourdomain.com) at the VPS and serve it over HTTPS.</li>
            <li>Enter the server address and admin token above. They are checked before saving.</li>
        </ol>
    </section>
</x-layouts.admin>
