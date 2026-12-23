<x-layouts.admin title="Equipment List" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('gym.dashboard') }}">Dashboard</a> / <a href="{{ route('gym.fitness-center.centers.index') }}">Fitness Center</a></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Equipment List</h1>
            <p class="mt-1 text-sm text-slate-500">Track equipment purchases, warranty, maintenance and condition.</p>
        </div>
    </x-slot:header>
    @include('gym.fitness-center.partials.errors')
    <x-admin.branch-scope :branch="$selectedBranch" />
    <form method="GET" class="flex flex-wrap items-end gap-3">
        <x-form.input name="search" label="Search" :value="request('search')" placeholder="Name or serial number" />
        <x-form.input name="from" label="Purchased From" type="date" :value="request('from')" />
        <x-form.input name="to" label="Purchased To" type="date" :value="request('to')" />
        <x-form.select name="status" label="Status" :options="['working' => 'Working', 'faulty' => 'Faulty', 'inactive' => 'Inactive']" :value="request('status')" placeholder="All statuses" />
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
        <a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.equipment.index') }}">Reset</a>
    </form>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                <th class="p-4">Equipment Name</th><th class="p-4">Fitness Center</th><th class="p-4">Serial Number</th><th class="p-4">Purchase Date</th><th class="p-4">Next Service</th><th class="p-4">Status</th><th class="p-4">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($items as $item)
                    <tr>
                        <td class="p-4 font-medium">{{ $item->name }}</td><td class="p-4">{{ $item->branch->name }}</td><td class="p-4">{{ $item->serial_number ?? '?' }}</td>
                        <td class="p-4">{{ $item->purchased_on?->format('d M Y') ?? '?' }}</td><td class="p-4">{{ $item->next_service_on?->format('d M Y') ?? '?' }}</td><td class="p-4">{{ ucfirst($item->status) }}</td>
                        <td class="p-4"><div class="flex items-center gap-3">
                            <a class="font-medium text-indigo-600" href="{{ route('gym.fitness-center.equipment.index', ['edit' => $item->id]) }}#editor">Edit</a>
                            <form method="POST" action="{{ route('gym.fitness-center.equipment.destroy', $item) }}" data-center-delete>@csrf @method('DELETE')<button class="text-rose-600">Delete</button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-10 text-center text-slate-500">No equipment found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $items->links() }}
    <form id="editor" method="POST" action="{{ $editing ? route('gym.fitness-center.equipment.update', $editing) : route('gym.fitness-center.equipment.store') }}" class="flex flex-col gap-4">
        @csrf @if ($editing) @method('PUT') @endif
        <x-form.section :title="$editing ? 'Edit Equipment' : 'Add Equipment'" description="Keep an inventory for each fitness center." icon="dumbbell">
            @include('gym.fitness-center.partials.branch')
            <x-form.input name="name" label="Equipment Name" :value="$editing?->name" maxlength="200" required />
            <x-form.input name="serial_number" label="Serial Number" :value="$editing?->serial_number" maxlength="100" />
            <x-form.input name="purchased_on" label="Purchase Date" type="date" :value="$editing?->purchased_on?->format('Y-m-d')" />
            <x-form.input name="purchase_cost" label="Purchase Cost" type="number" min="0" step="0.01" :value="$editing?->purchase_cost" />
            <x-form.input name="warranty_expires_on" label="Warranty Expiry" type="date" :value="$editing?->warranty_expires_on?->format('Y-m-d')" />
            <x-form.input name="next_service_on" label="Next Service Date" type="date" :value="$editing?->next_service_on?->format('Y-m-d')" />
            <x-form.select name="status" label="Status" :options="['working' => 'Working', 'faulty' => 'Faulty', 'inactive' => 'Inactive']" :value="$editing?->status ?? 'working'" :placeholder="null" required />
            <x-form.textarea name="notes" label="Notes" :value="$editing?->notes" class="sm:col-span-2 xl:col-span-3" />
        </x-form.section>
        <div class="flex gap-3"><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save Equipment</button>
            @if ($editing)<a class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50" href="{{ route('gym.fitness-center.equipment.index') }}">Cancel Edit</a>@endif
        </div>
    </form>
</x-layouts.admin>
