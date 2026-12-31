@php
    use App\Jobs\SendLoggedMessage;
    use App\Models\WhatsappDevice;
    use App\Support\WhatsappHostingWorker;

    $inputClass = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm';
    $secondaryButton = 'rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50';
@endphp
<x-layouts.admin title="Free WhatsApp Phones" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div><h1 class="text-2xl font-semibold tracking-tight text-slate-900">Free WhatsApp Phones</h1><p class="mt-1 text-sm text-slate-500">Send reminders and bills from your own WhatsApp numbers. No per-message charges.</p></div>
        <a href="{{ route('gym.whatsapp-gateway.manager') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Send a Test Message</a>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')

    @unless ($available)
        <section class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-600">
            <h2 class="font-semibold text-slate-900">Not available yet</h2>
            <p class="mt-1">Free WhatsApp has not been switched on for your account yet. Please contact support. Until then you can use UltraMsg in the QR Manager.</p>
        </section>
    @else
        @if ($busy)
            <div data-auto-reload="8" class="flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800" role="status">
                <span class="size-2 animate-pulse rounded-full bg-indigo-500"></span> Working on it. This page refreshes by itself every few seconds.
            </div>
        @endif
        @if ($onHosting && ! $workerRunning)
            <p class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">The WhatsApp sender is not running at the moment, so pairing codes and messages are delayed. Please contact support if this lasts more than a few minutes.</p>
        @endif
        @if ($serverError)<p class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $serverError }}</p>@endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Phones linked</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $devices->where('is_active', true)->where('status', 'connected')->count() }} / {{ $devices->count() }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Sent today</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $todayTotal }} / {{ $todayLimit }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                @if ($onHosting)
                    <p class="text-sm text-slate-500">Waiting to be sent</p><p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $waiting }}</p>
                    <a href="{{ route('gym.whatsapp-gateway.history', ['status' => 'QUEUED']) }}" class="mt-1 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-500">See queued and failed messages</a>
                @else
                    <p class="text-sm text-slate-500">How sending works</p><p class="mt-1 text-sm text-slate-600">Each message goes from the least used connected phone. When every phone is full, messages wait until {{ SendLoggedMessage::HELD_SEND_HOUR }}:00 AM tomorrow.</p>
                    <a href="{{ route('gym.whatsapp-gateway.history', ['status' => 'QUEUED']) }}" class="mt-1 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-500">See queued and failed messages</a>
                @endif
            </div>
        </div>

        <div class="flex flex-col gap-4">
            @forelse ($devices as $device)
                @php
                    $linked = $device->status === 'connected' && $device->pending_action === null;
                    $code = $device->onHosting() ? $device->pairingCodeValid() : null;
                @endphp
                <section @class(['rounded-xl border bg-white p-5', 'border-emerald-200' => $linked && $device->is_active, 'border-indigo-300 ring-2 ring-indigo-100' => $code !== null, 'border-slate-200' => ! ($linked && $device->is_active) && $code === null])>
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="font-semibold text-slate-900">{{ $device->name }}</h2>
                            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                                <x-admin.status-badge :status="match (true) { $device->pending_action !== null => 'pending', ! $device->is_active => 'closed', $device->status === 'connected' => 'active', $device->status === 'disconnected' => 'suspended', default => 'pending' }">{{ $device->is_active || $device->pending_action !== null ? $device->statusLabel() : 'Switched off' }}</x-admin.status-badge>
                                @if ($device->phone)<span>+{{ $device->phone }}</span>@endif
                                <span class="tabular-nums">Today: {{ $device->sentToday() }} / {{ $device->daily_limit }}</span>
                            </p>
                        </div>
                        @if ($device->pending_action === null)
                            <div class="flex flex-wrap gap-2">
                                @if ($device->status === 'connected')
                                    <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.logout', $device) }}">@csrf<button class="{{ $secondaryButton }}" data-confirm="Log out {{ $device->name }}? It stops sending until it is linked again.">Logout</button></form>
                                @endif
                                <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.destroy', $device) }}">@csrf @method('DELETE')<button class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50" data-confirm="Remove {{ $device->name }}? It stops sending straight away.">Remove</button></form>
                            </div>
                        @endif
                    </div>

                    @if ($device->onHosting() && ! $linked && $device->pending_action === null)
                        <div class="mt-4 rounded-lg bg-slate-50 p-4">
                            @if ($code !== null)
                                <p class="text-sm font-medium text-slate-700">Pairing code for +{{ $device->pairing_phone }}</p>
                                <p class="mt-2 font-mono text-4xl font-semibold tracking-[0.3em] text-indigo-700 select-all" aria-label="Pairing code {{ implode(' ', str_split($code)) }}">{{ substr($code, 0, 4) }}-{{ substr($code, 4) }}</p>
                                <ol class="mt-4 list-inside list-decimal space-y-1 text-sm text-slate-600">
                                    <li>On the phone with number <strong>+{{ $device->pairing_phone }}</strong>, open <strong>WhatsApp</strong>.</li>
                                    <li>Tap <strong>⋮ (Android)</strong> or <strong>Settings (iPhone)</strong> › <strong>Linked devices</strong> › <strong>Link a device</strong>.</li>
                                    <li>Below the camera, tap <strong>Link with phone number instead</strong>.</li>
                                    <li>Type the code above. This page turns green once it is linked.</li>
                                </ol>
                                <p class="mt-3 text-xs text-slate-500">The code works for {{ WhatsappHostingWorker::CODE_VALID_MINUTES }} minutes. If it runs out, ask for a new one below.</p>
                            @elseif ($device->isWaitingForCode())
                                <p class="flex items-center gap-2 text-sm text-slate-700"><span class="size-2 animate-pulse rounded-full bg-indigo-500"></span> Getting a pairing code for +{{ $device->pairing_phone }}. This usually takes under a minute.</p>
                            @else
                                @if ($device->pairing_error)<p class="mb-3 text-sm text-rose-600" role="alert">{{ $device->pairing_error }}</p>@endif
                                @if ($device->status === 'disconnected')<p class="mb-3 text-sm text-slate-600">WhatsApp logged this phone out (from the phone, or after it was offline for too long). Link it again to keep sending.</p>@endif
                            @endif
                            @unless ($device->isWaitingForCode())
                                <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.pair', $device) }}" class="mt-3 flex flex-wrap items-end gap-3">
                                    @csrf
                                    <label class="text-sm font-medium text-slate-700" for="number-{{ $device->id }}">WhatsApp number with country code
                                        <input id="number-{{ $device->id }}" name="whatsapp_number" type="tel" inputmode="numeric" value="{{ $device->pairing_phone ?? $device->phone }}" maxlength="20" required placeholder="919876543210" class="{{ $inputClass }} w-56">
                                    </label>
                                    <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $code !== null ? 'Get a New Code' : 'Get Pairing Code' }}</button>
                                </form>
                            @endunless
                        </div>
                    @elseif (! $device->onHosting() && $device->status !== 'connected')
                        <div class="mt-4 flex flex-col items-start gap-2">
                            <img src="{{ route('gym.whatsapp-gateway.devices.qr', $device) }}" data-refresh-image="20" alt="QR code to link {{ $device->name }}" class="size-56 rounded-lg border border-slate-200 bg-white object-contain">
                            <p class="text-xs text-slate-500">On the phone: WhatsApp › Linked Devices › Link a Device, then scan. The code renews every 20 seconds. <a href="{{ route('gym.whatsapp-gateway.devices.index') }}" class="font-medium text-indigo-600">I've scanned it, check again</a></p>
                        </div>
                    @endif

                    @if ($device->pending_action === null)
                        <details class="mt-4">
                            <summary class="cursor-pointer text-sm font-medium text-indigo-600">Name, daily limit and on/off</summary>
                            <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.update', $device) }}" class="mt-3 grid max-w-xl gap-3 sm:grid-cols-2">
                                @csrf @method('PUT')
                                <label class="text-sm font-medium text-slate-700" for="name-{{ $device->id }}">Name
                                    <input id="name-{{ $device->id }}" name="name" value="{{ $device->name }}" maxlength="60" required class="{{ $inputClass }}">
                                </label>
                                <label class="text-sm font-medium text-slate-700" for="limit-{{ $device->id }}">Messages per day
                                    <input id="limit-{{ $device->id }}" name="daily_limit" type="number" min="1" max="1000" value="{{ $device->daily_limit }}" required class="{{ $inputClass }} tabular-nums">
                                </label>
                                <input type="hidden" name="is_active" value="0">
                                <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2"><input type="checkbox" name="is_active" value="1" @checked($device->is_active) class="size-4 accent-indigo-600"> Use this phone for sending</label>
                                <div class="sm:col-span-2"><button class="{{ $secondaryButton }} px-4 py-2">Save</button></div>
                            </form>
                        </details>
                    @endif
                </section>
            @empty
                <section class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500">No phones yet. Add your first phone below.</section>
            @endforelse
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-2">
            @if ($canAdd)
                <form method="POST" action="{{ route('gym.whatsapp-gateway.devices.store') }}" class="flex flex-col gap-4">
                    @csrf
                    <x-form.section title="Add a Phone" :description="$onHosting ? 'You get a pairing code to type on the phone.' : 'You get a QR code to scan with the phone.'" icon="phone">
                        <x-form.input name="name" label="Phone Name" maxlength="60" required placeholder="Reception phone" />
                        @if ($onHosting)
                            <x-form.input name="whatsapp_number" label="WhatsApp Number" type="tel" maxlength="20" required placeholder="919876543210" hint="With country code, no + or spaces." />
                        @endif
                        <x-form.input name="daily_limit" label="Messages per day" type="number" min="1" max="1000" :value="WhatsappDevice::DEFAULT_DAILY_LIMIT" required hint="Around 50 is safe for a normal number." />
                    </x-form.section>
                    <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $onHosting ? 'Add Phone & Get Code' : 'Add Phone & Show QR' }}</button></div>
                </form>
            @else
                <p class="text-sm text-slate-500">You have linked the most phones allowed ({{ WhatsappDevice::MAX_PER_ACCOUNT }}).</p>
            @endif

            <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
                <h2 class="font-semibold text-slate-900">How it works</h2>
                <ol class="mt-2 list-inside list-decimal space-y-1">
                    <li>Add a phone with its WhatsApp number and a daily limit.</li>
                    @if ($onHosting)
                        <li>Within a minute an 8-character pairing code appears on this page.</li>
                        <li>On that phone: WhatsApp › Linked devices › Link a device › <strong>Link with phone number instead</strong>, then type the code.</li>
                    @else
                        <li>Scan the QR code with that phone: WhatsApp › Linked devices › Link a device.</li>
                    @endif
                    <li>Done. Automatic reminders (WhatsApp Settings), Extended WhatsApp and messages from member profiles now go out from your phones.</li>
                </ol>
                <h2 class="mt-4 font-semibold text-slate-900">Good to know</h2>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    <li><strong>Several phones:</strong> each sends up to its daily limit, then the next phone takes over. Add more phones to send more each day.</li>
                    @if ($onHosting)
                        <li><strong>Timing:</strong> messages go out within a few minutes, about one every {{ \App\Support\MessageCenter::WHATSAPP_GAP_SECONDS }} seconds per phone. When every phone is full, the rest wait for tomorrow. Messages not sent within {{ WhatsappHostingWorker::MAX_WAIT_HOURS }} hours are marked failed.</li>
                    @endif
                    <li><strong>The phone</strong> doesn't have to stay open, but it must go online at least once every 14 days or WhatsApp unlinks it.</li>
                    <li><strong>Stay safe:</strong> this is an unofficial connection. Message only your own members and enquiries, keep new numbers around 50 a day, and don't send promotions to people who never contacted you. Numbers that send spam can be blocked by WhatsApp.</li>
                    <li><strong>Check results</strong> in Messages History, which shows which phone sent each message.</li>
                </ul>
            </section>
        </div>
    @endunless
</x-layouts.admin>
