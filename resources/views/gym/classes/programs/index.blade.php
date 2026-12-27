@php
    use App\Support\ClassOptions;
@endphp

<x-layouts.admin title="Program List" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Fixed Program Listing', 'note' => 'Online programs members join through a meeting link.'])
        <a href="{{ route('gym.classes.programs.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add Program
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.programs.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1 lg:max-w-sm">
                <label for="program-search" class="sr-only">Search programs</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input id="program-search" type="search" name="search" value="{{ $search }}" placeholder="Search" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <label for="type" class="sr-only">Program Type</label>
            <select id="type" name="type" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">All Program Types</option>
                @foreach (ClassOptions::PROGRAM_TYPES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['type'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
        </form>

        <form id="bulk-form" method="POST" action="{{ route('gym.classes.programs.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="activate" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Activate</button>
            <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected programs?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Deactivate</button>
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected programs? Their attendance is deleted too." disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                        <th scope="col" class="px-3 py-3">Program Name</th>
                        <th scope="col" class="px-3 py-3">Program Days</th>
                        <th scope="col" class="px-3 py-3">Program Type</th>
                        <th scope="col" class="px-3 py-3">Link</th>
                        <th scope="col" class="px-3 py-3">Status</th>
                        <th scope="col" class="px-3 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @forelse ($programs as $program)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><label class="sr-only" for="select-{{ $program->id }}">Select {{ $program->name }}</label><input id="select-{{ $program->id }}" type="checkbox" name="ids[]" value="{{ $program->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="px-3 py-3">
                                <p class="font-medium text-slate-900">{{ $program->name }}</p>
                                <p class="text-xs text-slate-500">{{ $program->branch->name }} · {{ substr((string) $program->start_time, 0, 5) }}@if ($program->end_time) – {{ substr((string) $program->end_time, 0, 5) }}@endif @if ($program->trainers->isNotEmpty()) · {{ $program->trainers->pluck('name')->implode(', ') }}@endif</p>
                            </td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ ClassOptions::daysLabel($program->working_days) }}</td>
                            <td class="px-3 py-3 text-slate-700">{{ ClassOptions::PROGRAM_TYPES[$program->program_type] ?? $program->program_type }}</td>
                            <td class="max-w-56 truncate px-3 py-3"><a href="{{ $program->meeting_link }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:text-indigo-500">{{ $program->meeting_link }}</a></td>
                            <td class="px-3 py-3"><x-admin.status-badge :status="$program->deactivated_at ? 'closed' : 'active'">{{ $program->deactivated_at ? 'Deactivated' : 'Active' }}</x-admin.status-badge></td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <button type="button" data-dialog-open="cancellations-{{ $program->id }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Cancellations @if ($program->cancellations->isNotEmpty())<span class="tabular-nums">({{ $program->cancellations->count() }})</span>@endif</button>
                                <a href="{{ route('gym.classes.programs.edit', $program) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Edit</a>
                                <dialog id="cancellations-{{ $program->id }}" aria-labelledby="cancellations-{{ $program->id }}-title" class="m-auto w-full max-w-md rounded-xl border border-slate-200 p-0 text-left whitespace-normal shadow-xl backdrop:bg-slate-900/40">
                                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                                        <h2 id="cancellations-{{ $program->id }}-title" class="text-base font-semibold text-slate-900">Program Cancellations · {{ $program->name }}</h2>
                                        <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close"><x-admin.icon name="x" class="size-5" /></button>
                                    </div>
                                    <div class="flex flex-col gap-4 p-5 text-sm">
                                        <ul class="divide-y divide-slate-100">
                                            @forelse ($program->cancellations as $cancellation)
                                                <li class="flex items-center justify-between gap-3 py-2">
                                                    <span><span class="font-medium text-slate-900">{{ $cancellation->cancelled_on->format('D, d M Y') }}</span>@if ($cancellation->reason) <span class="text-slate-500">· {{ $cancellation->reason }}</span>@endif</span>
                                                    <form method="POST" action="{{ route('gym.classes.programs.cancellations.destroy', [$program, $cancellation]) }}">@csrf @method('DELETE')<button class="text-xs font-medium text-indigo-600 hover:underline">Run again</button></form>
                                                </li>
                                            @empty
                                                <li class="py-2 text-slate-500">No cancellations in the last 30 days or ahead.</li>
                                            @endforelse
                                        </ul>
                                        <form method="POST" action="{{ route('gym.classes.programs.cancellations.store', $program) }}" class="flex flex-col gap-3">
                                            @csrf
                                            <x-form.input name="cancelled_on" label="Cancel on" type="date" :min="today()->toDateString()" required />
                                            <x-form.input name="reason" label="Reason" maxlength="255" />
                                            <button class="self-start rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500">Cancel Program</button>
                                        </form>
                                    </div>
                                </dialog>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No programs yet. Add a program for your online sessions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($programs->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $programs->links() }}</div>
        @endif
    </section>
</x-layouts.admin>
