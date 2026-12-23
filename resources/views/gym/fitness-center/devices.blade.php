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
                        <td class="p-4">{{ $item->branch->name }}</td><td class="p-4">{{ str_replace('_', ' & ', ucfirst($item->device_type)) }}<span class="block text-xs text-slate-500">{{ implode(', ', $item->storage_types) }}</span></td><td class="p-4 text-slate-500">Not configured</td>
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
