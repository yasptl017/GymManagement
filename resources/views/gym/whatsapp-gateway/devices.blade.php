<x-layouts.admin title="Free WhatsApp Phones" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">Free WhatsApp Phones</h1><p class="mt-1 text-sm text-slate-500">Link your own WhatsApp numbers by QR code. No per-message charges.</p></div>
        <a href="{{ route('gym.whatsapp-gateway.manager') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">QR Manager &amp; Test</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')

    @unless ($available)
        <section class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">
            <h2 class="font-semibold text-slate-900">Not available yet</h2>
            <p class="mt-1">Free WhatsApp needs the platform's WhatsApp server, which is not set up yet. Please contact support. Until then you can use UltraMsg in the QR Manager.</p>
        </section>
    @else
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><strong>Use carefully:</strong> this is an unofficial connection. Send only reminders and bills to your own members, keep the daily limit low on new numbers (around 50) and add more phones instead of raising it. Numbers that send spam can be blocked by WhatsApp.</p>
        @if ($serverError)<p class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $serverError }}</p>@endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Phones connected</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $devices->where('is_active', true)->where('status', 'connected')->count() }} / {{ $devices->count() }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Sent today</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $todayTotal }} / {{ $todayLimit }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">How sending works</p><p class="mt-1 text-sm text-slate-600">Each message goes from the least used connected phone. A full or offline phone is skipped. When every phone is full, messages wait until {{ \App\Jobs\SendLoggedMessage::HELD_SEND_HOUR }}:00 AM tomorrow.</p></div>
        </div>

        <div class="flex flex-col gap-4">
            @forelse ($devices as $device)
                <section @class(['rounded-xl border bg-white p-5', 'border-emerald-200' => $device->status === 'connected' && $device->is_active, 'border-slate-200' => ! ($device->status === 'connected' && $device->is_active)])>
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="font-semibold text-slate-900">{{ $device->name }}</h2>
                            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                                <x-admin.status-badge :status="match (true) { ! $device->is_active => 'closed', $device->status === 'connected' => 'active', $device->status === 'pending' => 'pending', default => 'suspended' }">{{ $device->is_active ? $device->statusLabel() : 'Switched off' }}</x-admin.status-badge>
                                @if ($device->phone)<span>+{{ $device->phone }}</span>@endif
                                <span class="tabular-nums">Today: {{ $device->sentToday() }} / {{ $device->daily_limit }}</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($device->status === 'connected')
                                <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.logout', $device) }}">@csrf<button class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50" data-confirm="Log out {{ $device->name }}?">Logout</button></form>
                            @endif
                            <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.destroy', $device) }}">@csrf @method('DELETE')<button class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50" data-confirm="Remove {{ $device->name }}? It stops sending straight away.">Remove</button></form>
                        </div>
                    </div>

                    <div class="mt-4 grid items-start gap-6 lg:grid-cols-2">
                        <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.update', $device) }}" class="grid gap-3 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <label class="text-sm font-medium text-slate-700">Name
                                <input name="name" value="{{ $device->name }}" maxlength="60" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </label>
                            <label class="text-sm font-medium text-slate-700">Messages per day
                                <input name="daily_limit" type="number" min="1" max="1000" value="{{ $device->daily_limit }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                            </label>
                            <input type="hidden" name="is_active" value="0">
                            <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2"><input type="checkbox" name="is_active" value="1" @checked($device->is_active) class="size-4 accent-indigo-600"> Use this phone for sending</label>
                            <div class="sm:col-span-2"><button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Save</button></div>
                        </form>

                        @if ($device->status !== 'connected')
                            <div class="flex flex-col items-start gap-2">
                                <img src="{{ route('gym.whatsapp-gateway.devices.qr', $device) }}" data-refresh-image="20" alt="QR code to link {{ $device->name }}" class="size-56 rounded-lg border border-slate-200 bg-white object-contain">
                                <p class="text-xs text-slate-500">On the phone: WhatsApp › Settings › Linked Devices › Link a Device, then scan. The code renews every 20 seconds. <a href="{{ route('gym.whatsapp-gateway.devices.index') }}" class="font-medium text-indigo-600">I've scanned it, check again</a></p>
                            </div>
                        @endif
                    </div>
                </section>
            @empty
                <section class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500">No phones yet. Add your first phone below and scan its QR code.</section>
            @endforelse
        </div>

        @if ($canAdd)
            <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.store') }}" class="flex flex-col gap-4">
                @csrf
                <x-form.section title="Add a Phone" description="Give it a name you will recognise, e.g. Reception phone." icon="phone">
                    <x-form.input name="name" label="Phone Name" maxlength="60" required placeholder="Reception phone" />
                    <x-form.input name="daily_limit" label="Messages per day" type="number" min="1" max="1000" :value="\App\Models\WhatsappDevice::DEFAULT_DAILY_LIMIT" required hint="Around 50 is safe for a normal number." />
                </x-form.section>
                <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Phone &amp; Show QR</button></div>
            </form>
        @else
            <p class="text-sm text-slate-500">You have linked the most phones allowed ({{ \App\Models\WhatsappDevice::MAX_PER_ACCOUNT }}).</p>
        @endif
    @endunless
</x-layouts.admin>
