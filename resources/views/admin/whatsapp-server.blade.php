<x-layouts.admin title="WhatsApp Server">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">WhatsApp Server</h1><p class="mt-1 text-sm text-slate-500">Your own free WhatsApp gateway. Gyms link their phones to it by QR code under Free WhatsApp Phones.</p></div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Status</p><p class="mt-1 text-lg font-semibold text-slate-900">{{ $server->exists ? 'Connected '.$server->verified_at?->diffForHumans() : 'Not set up' }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Phones added by gyms</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $phones }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Phones linked</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $connectedPhones }}</p></div>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
        <h2 class="mb-2 font-semibold text-slate-900">Set up</h2>
        <ol class="list-inside list-decimal space-y-1">
            <li>Take a small Linux VPS (1 GB RAM is enough). Shared web hosting cannot keep WhatsApp connected.</li>
            <li>Install Docker, then run the free, open-source <a href="https://github.com/asternic/wuzapi" target="_blank" rel="noopener noreferrer" class="font-medium text-indigo-600">wuzapi</a> server with a long random <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-800">WUZAPI_ADMIN_TOKEN</code>.</li>
            <li>Point a sub-domain (e.g. wa.yourdomain.com) at the VPS and serve it over HTTPS, so tokens are never sent in plain text.</li>
            <li>Enter the server address and admin token below. They are checked before saving.</li>
        </ol>
    </section>

    <form method="POST" action="{{ route('admin.whatsapp-server.update') }}" class="flex flex-col gap-4">
        @csrf @method('PUT')
        <x-form.section title="Server" description="The admin token is stored encrypted and never shown again." icon="settings">
            <x-form.input name="base_url" label="Server Address" type="url" :value="$server->setting('base_url')" maxlength="200" required placeholder="https://wa.yourdomain.com" />
            <x-form.input name="admin_token" label="Admin Token" type="password" autocomplete="off" :value="null" maxlength="200" :placeholder="$server->masked('admin_token') ?? 'Paste WUZAPI_ADMIN_TOKEN'" :hint="$server->credential('admin_token') ? 'Saved. Leave empty to keep it.' : null" :required="! $server->credential('admin_token')" />
        </x-form.section>
        <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Check &amp; Save Server</button></div>
    </form>
</x-layouts.admin>
