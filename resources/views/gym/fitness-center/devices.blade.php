<x-layouts.admin title="Biometric Devices" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Biometric Devices</h1>
            <p class="mt-1 text-sm text-slate-500">Register biometric devices and their access settings.</p>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <x-admin.branch-scope :branch="$selectedBranch" />
    <div class="flex flex-wrap gap-3">
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.settings.edit', 'extended-biometric-manager') }}">Extended Biometric Settings</a>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.settings.edit', 'settings') }}#biometric">Basic Biometric Settings</a>
    </div>
    <section class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-4 text-sm text-slate-700">
        <h2 class="font-semibold text-slate-900">Connect a device</h2>
        <p class="mt-1">On the device, open Comm. &rarr; Cloud Server Setting (ADMS) and enter the server below, then register its serial number here. Members are added to the device from their profile, check-ins arrive as they punch, and expired members are blocked every night on devices with the expiry rule on.</p>
        <dl class="mt-2 grid gap-1 sm:grid-cols-[auto_1fr] sm:gap-x-4">
            <dt class="text-slate-500">Server address</dt><dd class="font-mono">{{ request()->getHost() }}</dd>
            <dt class="text-slate-500">Server port</dt><dd class="font-mono">{{ request()->getPort() }}</dd>
            <dt class="text-slate-500">HTTPS</dt><dd>{{ request()->isSecure() ? 'On' : 'Off' }}</dd>
        </dl>
    </section>
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search Devices" :value="request('search')" placeholder="Name or serial number" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.devices.index') }}">Reset</a>
    </form>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="p-4">Device</th><th class="p-4">Fitness Center</th><th class="p-4">Type / Storage</th><th class="p-4">Connection</th><th class="p-4">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr>
                        <td class="p-4 font-medium">{{ $item->name }}<span class="block text-xs text-slate-500">{{ $item->serial_number }}</span></td>
                        <td class="p-4">{{ $item->branch->name }}</td><td class="p-4">{{ str_replace('_', ' & ', ucfirst($item->device_type)) }}<span class="block text-xs text-slate-500">{{ implode(', ', $item->storage_types) }}</span></td><td class="p-4">@if ($item->last_seen_at)<span @class(['font-medium', 'text-emerald-700' => $item->last_seen_at->gt(now()->subMinutes(5)), 'text-slate-600' => $item->last_seen_at->lte(now()->subMinutes(5))])>{{ $item->last_seen_at->gt(now()->subMinutes(5)) ? 'Online' : 'Offline' }}</span><span class="block text-xs text-slate-500">Last seen {{ $item->last_seen_at->diffForHumans() }}</span>@else<span class="text-slate-500">Never connected</span>@endif</td>
                        <td class="p-4"><div class="flex items-center gap-3">
                            <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.devices.index', ['edit' => $item->id]) }}#editor">Edit</a>
                            <form method="POST" action="{{ route('gym.fitness-center.devices.destroy', $item) }}" data-center-delete>@csrf @method('DELETE')<button class="text-rose-600">Delete</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-10 text-center text-slate-500">No biometric devices registered.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
    @if ($deviceOptions !== [])
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Perform Device Operations</h2>
            <form method="POST" action="{{ route('gym.fitness-center.devices.operate') }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <x-form.select name="device_id" label="Select Device" :options="$deviceOptions" placeholder="Select Devices" required />
                <x-form.select name="operation" label="Select Device Operation" :options="\App\Support\BiometricSync::DEVICE_OPERATIONS" placeholder="Select Device Operation" required />
                <button data-confirm="Perform this operation on the device?" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Perform Operations On Device</button>
            </form>
        </section>
        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <h2 class="border-b border-slate-200 px-5 py-4 text-base font-semibold text-slate-900">Command Log Details</h2>
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="p-3">Queued</th><th class="p-3">Device</th><th class="p-3">Operation</th><th class="p-3">Member</th><th class="p-3">Status</th><th class="p-3">Result</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($commandLog as $command)
                        <tr>
                            <td class="p-3 whitespace-nowrap">{{ $command->created_at->format('d M Y, g:i A') }}</td>
                            <td class="p-3">{{ $command->device?->name }}</td>
                            <td class="p-3">{{ \App\Support\BiometricSync::DEVICE_OPERATIONS[$command->action] ?? \App\Support\MemberProfileOptions::BIOMETRIC_ACTIONS[$command->action]['label'] ?? $command->action }}</td>
                            <td class="p-3">{{ $command->member?->customer_name ?? '—' }}</td>
                            <td class="p-3">{{ ucfirst($command->status) }}</td>
                            <td class="p-3">{{ $command->result ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-8 text-center text-slate-500">No device commands yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endif
    <form id="editor" method="POST" action="{{ $editing ? route('gym.fitness-center.devices.update', $editing) : route('gym.fitness-center.devices.store') }}" class="flex flex-col gap-4">
        @csrf @if ($editing) @method('PUT') @endif
        <x-form.section :title="$editing ? 'Edit Biometric Device' : 'Add Biometric Device'" description="Device commands and attendance sync require a connected provider." icon="settings">
            @include('gym.fitness-center.partials.branch')
            <x-form.input name="name" label="Device Name" :value="$editing?->name" required />
            <x-form.input name="serial_number" label="Device Serial Number" :value="$editing?->serial_number" required />
            <x-form.select name="device_type" label="Device Type" :options="['finger' => 'Finger', 'face' => 'Face', 'face_finger' => 'Face & Finger']" :value="$editing?->device_type ?? 'finger'" :placeholder="null" required />
            <x-form.select name="expiry_rule" label="Expiry Rule" :options="[1 => 'Applicable', 0 => 'Not Applicable']" :value="(int) ($editing?->expiry_rule ?? true)" :placeholder="null" required />
            <x-form.select name="server" label="Device Server" :options="['etime' => 'ESSL E-Time Track Lite', 'epush' => 'ESSL EPUSH']" :value="$editing?->server ?? 'etime'" :placeholder="null" required />
            <fieldset class="sm:col-span-2 xl:col-span-3">
                <legend class="mb-2 text-sm font-medium text-slate-700">Device Storage Type *</legend>
                <div class="flex flex-wrap gap-4">
                    @foreach (['customers' => 'Customers', 'trainers' => 'Trainers', 'staff' => 'Staff Members'] as $value => $label)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="storage_types[]" value="{{ $value }}" @checked(in_array($value, old('storage_types', $editing?->storage_types ?? ['customers'])))>{{ $label }}</label>
                    @endforeach
                </div>
                @error('storage_types')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </fieldset>
        </x-form.section>
        <div class="flex gap-3"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Device</button>
            @if ($editing)<a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.devices.index') }}">Cancel Edit</a>@endif
        </div>
    </form>
</x-layouts.admin>
