<x-layouts.admin :title="$definition['title']" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $definition['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">Choose a fitness center to manage its configuration.</p>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$branch?->id" required />
        <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Load Settings</button>
    </form>
    @if ($branch)
        <form method="POST" action="{{ route('gym.fitness-center.settings.update', $page) }}" class="flex flex-col gap-6" autocomplete="off">
            @csrf @method('PUT')
            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
            @foreach ($definition['groups'] as $group => $groupFields)
                <x-form.section :title="$group" :description="$branch->name" icon="settings">
                    @foreach ($groupFields as $name => $field)
                        @if ($field['type'] === 'boolean')
                            <x-form.select :name="$name" :label="$field['label']" :options="[1 => 'Yes', 0 => 'No']" :value="(int) ($values[$name] ?? false)" :placeholder="null" />
                        @elseif ($field['type'] === 'select')
                            <x-form.select :name="$name" :label="$field['label']" :options="$field['options']" :value="$values[$name] ?? null" :placeholder="null" required />
                        @elseif ($field['type'] === 'textarea')
                            <x-form.textarea :name="$name" :label="$field['label']" :value="$values[$name] ?? null" class="sm:col-span-2 xl:col-span-3" />
                        @elseif ($field['type'] === 'password')
                            <x-form.input :name="$name" :label="$field['label']" type="password" autocomplete="new-password" :hint="$record?->{$name} ? 'A credential is saved. Leave blank to keep it.' : 'No credential saved yet.'" />
                        @elseif ($field['type'] === 'number')
                            <x-form.input :name="$name" :label="$field['label']" type="number" :value="$values[$name] ?? null" :min="$field['min']" :max="$field['max']" required />
                        @else
                            <x-form.input :name="$name" :label="$field['label']" :type="$field['type']" :value="$values[$name] ?? null" />
                        @endif
                    @endforeach
                </x-form.section>
            @endforeach
            <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Settings</button></div>
        </form>
        @if ($page === 'invoice-settings')
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-semibold text-slate-900">Number Preview</h2>
                <div class="mt-3 flex flex-wrap gap-6 text-sm">
                    @foreach (['invoice' => 'Invoice', 'receipt' => 'Receipt'] as $prefix => $label)
                        <p>{{ $label }}: <strong>{{ ($values[$prefix.'_prefix'] ?? '').(($values[$prefix.'_zero'] ?? false) ? str_pad((string) $values[$prefix.'_start'], (int) $values[$prefix.'_width'], '0', STR_PAD_LEFT) : $values[$prefix.'_start']).($values[$prefix.'_suffix'] ?? '') }}</strong></p>
                    @endforeach
                </div>
            </section>
        @endif
        @if ($page === 'extended-biometric-manager')
            <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-semibold text-slate-900">Biometric Devices ({{ $devices->count() }})</h2>
                    <a class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500" href="{{ route('gym.fitness-center.devices.index') }}">Manage Devices</a>
                </div>
                @forelse ($devices as $device)
                    <div class="flex flex-wrap justify-between gap-2 border-t border-slate-100 pt-3 text-sm"><span>{{ $device->name }} ? {{ $device->serial_number }}</span><span class="text-slate-500">Connection not configured</span></div>
                @empty
                    <p class="text-sm text-slate-500">No biometric devices registered for this center.</p>
                @endforelse
                <p class="text-sm text-slate-500">Device registration and settings are saved here. Restarting devices, syncing attendance and changing device access require a biometric provider connection.</p>
            </section>
        @endif
        @if ($page === 'email-manager')
            <form method="POST" action="{{ route('gym.fitness-center.email.test') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $branch->id }}">
                <x-form.input name="test_email" label="Test Email" type="email" hint="Uses the saved SMTP configuration." required />
                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Send Test Email</button>
            </form>
        @endif
        @if ($page === 'dlt-otp-manager')
            <p class="text-sm text-slate-500">These settings store your registered DLT and app details. OTP delivery requires your SMS vendor integration.</p>
        @endif
    @else
        <p class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-slate-500">Add a fitness center before configuring settings. <a class="text-indigo-600" href="{{ route('gym.fitness-center.centers.create') }}">Add Fitness Center</a></p>
    @endif
</x-layouts.admin>
