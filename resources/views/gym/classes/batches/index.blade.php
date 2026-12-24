@php
    use App\Support\ClassOptions;
    use App\Support\MembershipPlanOptions;

    $isDeactivatedView = ($filters['view'] ?? null) === 'deactivated';
    $selectedDays = $filters['days'] ?? [];
@endphp

<x-layouts.admin title="Batch List" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Batch List</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $isDeactivatedView ? 'Deactivated Batches' : 'Batch Listing' }}</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('gym.members.clients') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="users" class="size-4" /> View Batchwise Members
            </a>
            <a href="{{ route('gym.classes.batches.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                <x-admin.icon name="plus" class="size-4" /> Add Batch
            </a>
        </div>
    </x-slot:header>

    <div class="flex flex-wrap items-center gap-2">
        @if ($isDeactivatedView)
            <a href="{{ route('gym.classes.batches.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">&larr; Back to active batches</a>
        @else
            <a href="{{ route('gym.classes.batches.index', ['view' => 'deactivated']) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Deactivated Batches</a>
        @endif
    </div>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.batches.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center">
            @if ($isDeactivatedView)
                <input type="hidden" name="view" value="deactivated">
            @endif
            <div class="relative flex-1 lg:max-w-sm">
                <label for="batch-search" class="sr-only">Search batches</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input id="batch-search" type="search" name="search" value="{{ $search }}" placeholder="Search" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <label for="category" class="sr-only">Category</label>
            <select id="category" name="category" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">Select Category</option>
                @foreach (MembershipPlanOptions::categories() as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <details class="relative">
                <summary class="cursor-pointer list-none rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">Select Day(s) {{ $selectedDays ? '('.count($selectedDays).')' : '' }} ▾</summary>
                <div class="absolute z-20 mt-1 flex w-44 flex-col gap-1 rounded-lg border border-slate-200 bg-white p-2 shadow-lg">
                    @foreach (ClassOptions::DAYS as $day => $short)
                        <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="days[]" value="{{ $day }}" @checked(in_array($day, $selectedDays, true)) class="size-4 rounded accent-indigo-600"> {{ $day }}</label>
                    @endforeach
                </div>
            </details>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
        </form>

        <form id="bulk-form" method="POST" action="{{ route('gym.classes.batches.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            @if ($isDeactivatedView)
                <button type="submit" name="action" value="activate" data-requires-selection data-confirm="Are you sure you want to activate the selected batches?" disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Activate</button>
            @else
                <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected batches?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Deactivate</button>
            @endif
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected batches? Their bookings are deleted too." disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                        <th scope="col" class="px-3 py-3">Batch Name</th>
                        <th scope="col" class="px-3 py-3">Time</th>
                        <th scope="col" class="px-3 py-3">Date</th>
                        <th scope="col" class="px-3 py-3">Service Categories</th>
                        <th scope="col" class="px-3 py-3 text-right">Capacity</th>
                        <th scope="col" class="px-3 py-3 text-right">Fixed Batch Members</th>
                        <th scope="col" class="px-3 py-3">Trainers</th>
                        <th scope="col" class="px-3 py-3">Days</th>
                        <th scope="col" class="px-3 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @forelse ($batches as $batch)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><label class="sr-only" for="select-{{ $batch->id }}">Select {{ $batch->name }}</label><input id="select-{{ $batch->id }}" type="checkbox" name="ids[]" value="{{ $batch->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="px-3 py-3">
                                <p class="font-medium text-slate-900">{{ $batch->name }}</p>
                                <p class="text-xs text-slate-500">{{ $batch->code }} · {{ $batch->branch->name }}@if ($batch->room_name) · {{ $batch->room_name }}@endif</p>
                                @if ($batch->gender !== 'unisex')
                                    <span class="mt-1 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ ClassOptions::GENDERS[$batch->gender] }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $batch->time_label }}</td>
                            <td class="px-3 py-3 whitespace-nowrap text-xs text-slate-600">{{ $batch->start_date?->format('M j, Y') ?? 'Ongoing' }}@if ($batch->end_date) – {{ $batch->end_date->format('M j, Y') }}@endif</td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ collect($batch->categories)->map(fn ($category) => MembershipPlanOptions::categories()[$category] ?? $category)->implode(', ') }}</td>
                            <td class="px-3 py-3 text-right text-slate-700 tabular-nums">{{ $batch->capacity ?? 'Unlimited' }}</td>
                            <td class="px-3 py-3 text-right text-slate-700 tabular-nums">{{ $batch->members_count }}</td>
                            <td class="px-3 py-3 text-xs text-slate-700">{{ $batch->trainers->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ ClassOptions::daysLabel($batch->working_days) }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('gym.classes.batches.edit', $batch) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Edit</a>
                                <a href="{{ route('gym.classes.bookings.index', ['batch' => $batch->id]) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Bookings</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-12 text-center text-sm text-slate-500">{{ $isDeactivatedView ? 'No deactivated batches.' : 'No batches yet. Add a batch to start taking class bookings.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($batches->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $batches->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
