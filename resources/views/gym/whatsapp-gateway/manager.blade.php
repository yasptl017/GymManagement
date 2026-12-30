<x-layouts.admin title="QR Manager" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">Unofficial WhatsApp Services</h1><p class="mt-1 text-sm text-slate-500">Link a WhatsApp number by QR code through your own UltraMsg instance.</p></div>
        <a href="{{ route('gym.whatsapp-gateway.settings') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">WhatsApp Settings</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    @if ($ownPhones > 0)
        <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Messages go out free through your {{ $ownPhones }} linked {{ str('phone')->plural($ownPhones) }}. UltraMsg below is not used while phones are added. <a href="{{ route('gym.whatsapp-gateway.devices.index') }}" class="font-semibold underline">Manage phones</a></p>
    @elseif ($freeAvailable)
        <p class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">Send WhatsApp for free: link one or more of your own phones and set how many messages each sends per day. <a href="{{ route('gym.whatsapp-gateway.devices.index') }}" class="font-semibold underline">Free WhatsApp Phones</a></p>
    @endif
    <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><strong>DISCLAIMER:</strong> This is an unofficial service powered by a third-party vendor. Use it for transactional alerts only; for full safety use the official WhatsApp Cloud API.</p>
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <div class="flex flex-col gap-6">
            <section @class(['rounded-xl border p-5', 'border-emerald-200 bg-emerald-50' => $state['connected'], 'border-slate-200 bg-white' => ! $state['connected']])>
                @if ($state['connected'])
                    <h2 class="font-semibold text-emerald-900">WhatsApp Connected</h2>
                    <p class="text-sm text-emerald-800">QR code scanned successfully. Connected as: {{ $state['phone'] ?? 'your phone' }}. If messages fail, log out and scan again.</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a href="https://web.whatsapp.com/" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-emerald-300 bg-white px-4 py-2 text-sm font-medium text-emerald-800">Open WhatsApp Web</a>
                        <form method="POST" action="{{ route('gym.whatsapp-gateway.logout') }}">@csrf<button class="rounded-lg border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-600" data-confirm="Log out the linked WhatsApp number?">Logout WhatsApp</button></form>
                    </div>
                @elseif ($configured)
                    <h2 class="font-semibold text-slate-900">Scan to link WhatsApp</h2>
                    @if ($state['error'])<p class="mt-1 text-sm text-rose-600" role="alert">{{ $state['error'] }}</p>@endif
                    <img src="{{ route('gym.whatsapp-gateway.qr') }}" alt="WhatsApp QR code" class="mt-3 size-64 rounded-lg border border-slate-200 bg-white object-contain">
                    <p class="mt-2 text-xs text-slate-500">The QR code can take a minute to appear. <a href="{{ route('gym.whatsapp-gateway.manager') }}" class="font-medium text-indigo-600">Refresh</a></p>
                @else
                    <h2 class="font-semibold text-slate-900">Not set up</h2>
                    <p class="text-sm text-slate-500">Save your UltraMsg instance below to show the QR code.</p>
                @endif
            </section>
            <form method="POST" action="{{ route('gym.whatsapp-gateway.credentials') }}" class="flex flex-col gap-4">
                @csrf @method('PUT')
                <x-form.section title="UltraMsg Instance" description="From your UltraMsg dashboard › Instance." icon="settings">
                    <x-form.input name="instance_id" label="Instance ID" :value="$account->setting('instance_id')" maxlength="40" required placeholder="instance12345" />
                    <x-form.input name="token" label="Token" type="password" autocomplete="off" :value="null" :placeholder="$account->masked('token') ?? 'Paste the instance token'" :hint="$account->credential('token') ? 'Saved. Leave empty to keep it.' : null" :required="! $account->credential('token')" />
                </x-form.section>
                <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button></div>
            </form>
        </div>
        <div class="flex flex-col gap-6">
            <form method="POST" action="{{ route('gym.whatsapp-gateway.test') }}" class="flex flex-col gap-4">
                @csrf
                <x-form.section title="Test Functionality" description="Sends one message straight away." icon="chat">
                    <x-form.input name="country_code" label="Country Code" :value="old('country_code', '91')" maxlength="5" required />
                    <x-form.input name="mobile" label="Mobile Number" type="tel" maxlength="14" required />
                    <x-form.textarea name="body" label="Message Content" :value="old('body')" maxlength="1000" required class="sm:col-span-2 xl:col-span-3" />
                </x-form.section>
                <div><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Send Test Message</button></div>
            </form>
            <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                <h2 class="mb-2 font-semibold text-slate-900">How to Connect</h2>
                <ol class="list-inside list-decimal space-y-1"><li>Open WhatsApp on your mobile device.</li><li>Go to Settings › Linked Devices.</li><li>Tap Link a Device and point your camera at the QR code.</li></ol>
                <h2 class="mt-4 mb-2 font-semibold text-slate-900">Knowledge Base</h2>
                <p><strong>What happens if my number gets blocked?</strong> Unofficial services carry a higher risk. Use them strictly for transactional messages, or move to the official WhatsApp Cloud API.</p>
            </section>
        </div>
    </div>
</x-layouts.admin>
