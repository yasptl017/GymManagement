@php($button = 'rounded-lg border bg-white px-3 py-1.5 text-sm font-medium disabled:cursor-not-allowed disabled:opacity-50')
<x-layouts.admin title="All Branches">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">Branches</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">All branches</h1>
            <p class="mt-1 text-sm text-slate-500">Every location of every gym. A closed branch stays in its gym's records but is marked closed.</p>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
            <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Branch, city or phone" class="min-w-56 flex-1" />
            <x-form.select name="gym_id" label="Gym" :options="$gyms->all()" :value="$filters['gym_id'] ?? null" placeholder="All gyms" />
            <x-form.select name="status" label="Status" :options="['open' => 'Open', 'closed' => 'Closed']" :value="$filters['status'] ?? null" placeholder="All" />
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
            <a href="{{ route('admin.branches.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
        </form>
        <form id="branch-bulk" method="POST" action="{{ route('admin.branches.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button name="action" value="open" data-requires-selection disabled class="{{ $button }} border-slate-300 text-slate-700 hover:bg-slate-50">Open</button>
            <button name="action" value="close" data-requires-selection disabled data-confirm="Close the selected branches?" class="{{ $button }} border-rose-200 text-rose-600 hover:bg-rose-50">Close</button>
            @foreach (['ids', 'ids.*', 'action'] as $field)
                @error($field)<p class="w-full text-sm text-rose-600" role="alert">{{ $message }}</p>@enderror
            @endforeach
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                    <th class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                    <th class="px-4 py-3">Branch</th><th class="px-4 py-3">Gym</th><th class="px-4 py-3">City</th><th class="px-4 py-3 text-right">Live / All Members</th><th class="px-4 py-3">Own Login</th><th class="px-4 py-3">Status</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($branches as $branch)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><label class="sr-only" for="branch-{{ $branch->id }}">Select {{ $branch->name }}</label><input id="branch-{{ $branch->id }}" type="checkbox" name="ids[]" value="{{ $branch->id }}" form="branch-bulk" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $branch->name }}<p class="text-xs font-normal text-slate-500">{{ $branch->phone }}</p></td>
                            <td class="px-4 py-3"><a href="{{ route('admin.gyms.show', $branch->gym_id) }}" class="text-indigo-700 hover:underline">{{ $branch->gym?->name }}</a>@if ($branch->gym?->isSuspended())<span class="block text-xs text-rose-600">gym suspended</span>@endif</td>
                            <td class="px-4 py-3 text-slate-600">{{ $branch->city ?: '—' }}</td>
                            <td class="px-4 py-3 text-right text-slate-700 tabular-nums">{{ number_format($liveMembers[$branch->id] ?? 0) }} / {{ number_format($members[$branch->id] ?? 0) }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $branch->loginUser?->email ?? '—' }}</td>
                            <td class="px-4 py-3"><x-admin.status-badge :status="$branch->is_active ? 'active' : 'closed'">{{ $branch->is_active ? 'Open' : 'Closed' }}</x-admin.status-badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-16 text-center text-slate-500">No branches match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $branches->links() }}
</x-layouts.admin>
