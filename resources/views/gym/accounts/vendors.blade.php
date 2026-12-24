@php($button = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50')
<x-layouts.admin title="Vendor Listing" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">Vendor Listing</h1>
            <x-admin.branch-scope :branch="$selectedBranch" />
        </div>
        <button type="button" data-dialog-open="vendor-new" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Vendor</button>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            <x-form.input name="search" label="Search" :value="request('search')" placeholder="Search" class="min-w-64 flex-1" />
            <button class="{{ $button }}">Search</button>
            <a href="{{ route('gym.accounts.vendors.index') }}" class="py-2 text-sm text-indigo-600">Clear</a>
        </form>
        <form id="bulk-form" action="{{ route('gym.accounts.vendors.bulk') }}" method="POST" class="flex flex-wrap items-center gap-2 border-y border-slate-200 p-4">
            @csrf
            <span data-selected-count class="mr-2 text-sm text-slate-500">0 selected</span>
            <button name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete selected vendor?" class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600">Delete</button>
            <button name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate selected vendor?" class="{{ $button }}">Deactivate</button>
            <button name="action" value="activate" data-requires-selection data-confirm="Are you sure you want to activate selected vendor?" class="{{ $button }}">Activate</button>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="p-3"><input type="checkbox" data-select-all aria-label="Select all vendors" class="size-4 accent-indigo-600"></th>
                        @foreach(['Vendor title', 'Contact Name', 'Contact Number 1', 'Contact Number 2', 'Note', 'GST No.', 'Fitness Center', 'Status', 'Action'] as $heading)
                            <th scope="col" class="whitespace-nowrap p-3">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        <tr>
                            <td class="p-3"><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="bulk-form" data-select-row aria-label="Select {{ $item->name }}" class="size-4 accent-indigo-600"></td>
                            @foreach([$item->name, $item->contact_name, $item->phone_one, $item->phone_two, $item->note, $item->gst_number, $item->branch->name] as $cell)
                                <td class="p-3">{{ $cell ?: '—' }}</td>
                            @endforeach
                            <td class="p-3"><span @class(['rounded-full px-2.5 py-1 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $item->is_active, 'bg-slate-100 text-slate-500' => ! $item->is_active])>{{ $item->is_active ? 'Active' : 'Deactivated' }}</span></td>
                            <td class="p-3"><button type="button" data-dialog-open="vendor-{{ $item->id }}" class="font-medium text-indigo-600">Edit</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="p-12 text-center text-slate-500">No vendors found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $items->links() }}</div>
    </section>

    @include('gym.accounts.vendor-form', ['vendor' => null])
    @foreach($items as $vendor)
        @include('gym.accounts.vendor-form')
    @endforeach
</x-layouts.admin>
