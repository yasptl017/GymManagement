@php
    use App\Support\EnquiryOptions;
    use App\Support\FollowUpFilter;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $staffOptions = [FollowUpFilter::SYSTEM => 'System Generated'] + $employeeOptions;
    $mode = $filter->mode();
    $query = request()->except(['page', 'response']);
    $reopenTransfer = $errors->hasAny(['transfer_from', 'transfer_to']);
@endphp

<x-layouts.admin title="Follow Ups" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Follow Ups</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Follow Up Dashboard</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Welcome, {{ auth()->user()->name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('gym.follow-ups.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Export to CSV
            </a>
            <button type="button" data-dialog-open="transfer-dialog" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                <x-admin.icon name="transfer" class="size-4" /> Transfer Follow Ups
            </button>
        </div>
    </x-slot:header>

    {{-- What would you like to do? --}}
    <nav class="grid grid-cols-1 gap-2 sm:grid-cols-3" aria-label="What would you like to do?">
        @foreach (FollowUpFilter::MODES as $key => $label)
            <a
                href="{{ route('gym.follow-ups.index', [...$query, 'mode' => $key]) }}"
                @if ($mode === $key) aria-current="page" @endif
                @class([
                    'flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm font-medium transition-colors',
                    'border-indigo-600 bg-indigo-600 text-white shadow-sm' => $mode === $key,
                    'border-slate-200 bg-white text-slate-700 hover:border-slate-300' => $mode !== $key,
                ])
            >
                {{ $label }}
                <span @class(['rounded-full px-2 py-0.5 text-xs tabular-nums', 'bg-white/20' => $mode === $key, 'bg-slate-100 text-slate-600' => $mode !== $key])>{{ $modeCounts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Filters --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.follow-ups.index') }}" class="flex flex-col gap-4 p-5">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                <x-form.select name="assigned_to" label="Assign To" :options="$staffOptions" :value="$filter->get('assigned_to')" placeholder="All Staff" />
                @if ($mode === 'done')
                    <x-form.select name="response" label="Call Response" :options="FollowUpFilter::RESPONSES" :value="$filter->get('response')" placeholder="All Status" />
                @else
                    <x-form.select name="response" label="Call Response" :options="['open' => 'Open']" value="open" :placeholder="null" disabled hint="Only open follow ups are due." />
                @endif
                <x-form.select name="convertibility" label="Convertibility" :options="EnquiryOptions::for('convertibility')" :value="$filter->get('convertibility')" placeholder="All Convertibility" />
                <x-form.select name="gender" label="Gender" :options="EnquiryOptions::for('gender')" :value="$filter->get('gender')" placeholder="All" />
                <x-form.select name="client_type" label="Client Type" :options="['enquiry' => 'Enquiry', 'member' => 'Member']" :value="$filter->get('client_type')" placeholder="All" />
                <x-form.select name="type" label="Follow Up Type" :options="EnquiryOptions::for('followup_type')" :value="$filter->get('type')" placeholder="All Follow Up Type" />
                <x-form.select name="client_rep" label="Client Rep." :options="$employeeOptions" :value="$filter->get('client_rep')" placeholder="All Staff" />
                <x-form.select name="comment_by" label="Comment Added By" :options="$staffOptions" :value="$filter->get('comment_by')" placeholder="All Staff" />
                <x-form.input type="date" name="from" label="From" :value="$filter->get('from')" />
                <x-form.input type="date" name="to" label="To" :value="$filter->get('to')" />
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs text-slate-500">
                    @if ($mode === 'due')
                        Dates filter the scheduled follow up date, up to today.
                    @elseif ($mode === 'expected')
                        Dates filter the scheduled follow up date, after today.
                    @else
                        Dates filter when the follow up was logged.
                    @endif
                </p>
                <div class="flex gap-2">
                    @if ($filter->isFiltered())
                        <a href="{{ route('gym.follow-ups.index', ['mode' => $mode]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                    @endif
                    <button type="submit" class="rounded-lg bg-slate-900 px-6 py-2 text-sm font-semibold text-white hover:bg-slate-700">Search</button>
                </div>
            </div>
        </form>
    </section>

    {{-- Staff insights --}}
    <details class="group rounded-xl border border-slate-200 bg-white">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-3.5 [&::-webkit-details-marker]:hidden">
            <span class="text-sm font-semibold text-slate-900">Staff insights</span>
            <span class="flex items-center gap-1 text-sm font-medium text-indigo-600">
                <span class="group-open:hidden">Show all staff insights</span>
                <span class="hidden group-open:inline">Hide staff insights</span>
                <x-admin.icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180" />
            </span>
        </summary>
        <div class="overflow-x-auto border-t border-slate-200">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-2.5">Staff</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Missed</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Due Today</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Expected</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Done Today</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($staffInsights as $row)
                        <tr>
                            <th scope="row" class="px-5 py-2.5 font-medium text-slate-900">{{ $row['name'] }}</th>
                            <td @class(['px-5 py-2.5 text-right tabular-nums', 'font-semibold text-rose-600' => $row['missed'] > 0, 'text-slate-500' => $row['missed'] === 0])>{{ $row['missed'] }}</td>
                            <td class="px-5 py-2.5 text-right text-slate-700 tabular-nums">{{ $row['today'] }}</td>
                            <td class="px-5 py-2.5 text-right text-slate-700 tabular-nums">{{ $row['expected'] }}</td>
                            <td class="px-5 py-2.5 text-right text-slate-700 tabular-nums">{{ $row['done_today'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>

    {{-- Follow ups --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <form id="bulk-form" method="POST" action="{{ route('gym.follow-ups.destroy') }}" class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-4 py-3">
            @csrf
            @method('DELETE')
            <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700">Total Follow ups: <span class="tabular-nums">{{ $followUps->total() }}</span></span>
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" data-requires-selection data-confirm="Are you sure you want to delete the selected follow ups?" disabled class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">
                <x-admin.icon name="trash" class="size-4" /> Delete
            </button>
        </form>

        @if ($followUps->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="phone" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No follow ups here</p>
                <p class="text-sm text-slate-500">{{ $filter->isFiltered() ? 'Try different filters.' : ($mode === 'due' ? 'You are all caught up.' : 'Nothing to show yet.') }}</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3">
                                <label class="sr-only" for="select-all">Select all</label>
                                <input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600">
                            </th>
                            <th scope="col" class="px-3 py-3">Client</th>
                            <th scope="col" class="px-3 py-3">Follow Up Type</th>
                            <th scope="col" class="px-3 py-3">{{ $mode === 'done' ? 'Logged On' : 'Follow Up Date' }}</th>
                            <th scope="col" class="px-3 py-3">Assigned To</th>
                            <th scope="col" class="px-3 py-3">Convertibility</th>
                            <th scope="col" class="px-3 py-3">Comment</th>
                            <th scope="col" class="px-3 py-3">Client Rep.</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($followUps as $followUp)
                            @php($enquiry = $followUp->enquiry)
                            @php($overdueDays = $mode === 'due' && $followUp->next_followup_date->lt(today()) ? (int) $followUp->next_followup_date->diffInDays(today()) : 0)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <label class="sr-only" for="select-{{ $followUp->id }}">Select follow up for {{ $enquiry->customer_name }}</label>
                                    <input id="select-{{ $followUp->id }}" type="checkbox" name="ids[]" value="{{ $followUp->id }}" form="bulk-form" data-select-row data-client-id="{{ $followUp->enquiry_id }}" class="size-4 rounded border-slate-300 accent-indigo-600">
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $enquiry) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $enquiry->customer_name }}</a>
                                    <p class="text-xs whitespace-nowrap text-slate-500">{{ $enquiry->contact_number ?? 'Number not shared' }}</p>
                                    <p class="mt-1 flex items-center gap-1.5 text-xs">
                                        <span class="font-mono text-slate-500">{{ $enquiry->code }}</span>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $enquiry->status === 'converted' ? 'Member' : 'Enquiry' }}</span>
                                    </p>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ EnquiryOptions::label('followup_type', $followUp->type) }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    @if ($mode === 'done')
                                        <p class="text-slate-700">{{ $followUp->created_at->format('M j, Y') }}</p>
                                        <p class="text-xs text-slate-400">{{ $followUp->created_at->format('g:i a') }}</p>
                                    @else
                                        <p @class(['font-medium text-rose-600' => $overdueDays > 0, 'text-slate-700' => $overdueDays === 0])>{{ $followUp->next_followup_date->isToday() ? 'Today' : $followUp->next_followup_date->format('M j, Y') }}</p>
                                        @if ($overdueDays > 0)
                                            <p class="text-xs text-rose-500">{{ $overdueDays }} {{ Str::plural('day', $overdueDays) }} overdue</p>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ $followUp->assignee?->name ?? 'System Generated' }}</td>
                                <td class="px-3 py-3">
                                    <x-admin.status-badge :status="$followUp->convertibility">{{ EnquiryOptions::label('convertibility', $followUp->convertibility) }}</x-admin.status-badge>
                                    @if ($mode === 'done')
                                        <p class="mt-1 text-xs text-slate-500">{{ EnquiryOptions::label('response', $followUp->response) }}</p>
                                    @endif
                                </td>
                                <td class="max-w-64 px-3 py-3">
                                    <p class="text-xs text-slate-700">{{ Str::limit($followUp->comment, 90) }}</p>
                                    <p class="mt-1 text-[11px] text-slate-400">by {{ $followUp->creator?->name ?? 'System Generated' }}</p>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ $enquiry->clientRep?->name ?? 'Not Assigned' }}</td>
                                <td class="px-3 py-3">
                                    @include('gym.follow-ups.partials.row-actions', ['enquiry' => $enquiry])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 xl:hidden">
                @foreach ($followUps as $followUp)
                    @php($enquiry = $followUp->enquiry)
                    @php($isOverdue = $mode === 'due' && $followUp->next_followup_date->lt(today()))
                    <li class="flex gap-3 p-4">
                        <div class="pt-0.5">
                            <label class="sr-only" for="select-card-{{ $followUp->id }}">Select follow up for {{ $enquiry->customer_name }}</label>
                            <input id="select-card-{{ $followUp->id }}" type="checkbox" name="ids[]" value="{{ $followUp->id }}" form="bulk-form" data-select-row data-client-id="{{ $followUp->enquiry_id }}" class="size-4 rounded border-slate-300 accent-indigo-600">
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('gym.enquiries.follow-ups.index', $enquiry) }}" class="block truncate font-medium text-slate-900">{{ $enquiry->customer_name }}</a>
                                <p class="text-xs text-slate-500">{{ $enquiry->contact_number ?? 'Number not shared' }} · <span class="font-mono">{{ $enquiry->code }}</span></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-admin.status-badge :status="$followUp->convertibility">{{ EnquiryOptions::label('convertibility', $followUp->convertibility) }}</x-admin.status-badge>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ EnquiryOptions::label('followup_type', $followUp->type) }}</span>
                                <span @class(['text-xs', 'font-medium text-rose-600' => $isOverdue, 'text-slate-500' => ! $isOverdue])>
                                    {{ $mode === 'done' ? 'Logged '.$followUp->created_at->format('M j') : 'Due '.($followUp->next_followup_date->isToday() ? 'today' : $followUp->next_followup_date->format('M j')) }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600">{{ Str::limit($followUp->comment, 100) }}</p>
                            <p class="text-xs text-slate-500">Assigned to {{ $followUp->assignee?->name ?? 'System Generated' }} · Rep {{ $enquiry->clientRep?->name ?? 'Not Assigned' }}</p>
                            @include('gym.follow-ups.partials.row-actions', ['enquiry' => $enquiry])
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($followUps->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $followUps->links() }}
                </div>
            @endif
        @endif
    </section>

    {{-- Transfer follow ups --}}
    <dialog id="transfer-dialog" @if ($reopenTransfer) data-open-on-load @endif class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
        <form method="POST" action="{{ route('gym.follow-ups.transfer') }}">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Transfer Follow Ups</h2>
                <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                    <x-admin.icon name="x" />
                </button>
            </div>
            <div class="flex flex-col gap-4 p-5">
                <x-form.select name="transfer_from" label="Transfer from" :options="$staffOptions" placeholder="Select staff" required hint="All OPEN follow ups of this staff member will be moved." />
                <x-form.select name="transfer_to" label="Transfer to" :options="$employeeOptions" placeholder="Select staff" required hint="This staff member will take over those follow ups." />
                @if ($selectedBranch)
                    <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Only follow ups of the {{ $selectedBranch->name }} branch are transferred. Switch to All branches to transfer every branch.</p>
                @endif
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Transfer follow ups</button>
            </div>
        </form>
    </dialog>

    @include('gym.enquiries.partials.follow-up-dialog')
    @include('gym.enquiries.partials.whatsapp-dialog')
</x-layouts.admin>
