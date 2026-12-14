@php
    use App\Support\EnquiryFilter;
    use App\Support\EnquiryOptions;

    $query = request()->query();
    $withQuery = fn (array $changes): string => route('gym.enquiries.index', array_filter([...$query, ...$changes, 'page' => null], fn ($value) => $value !== null && $value !== ''));
    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $trainerOptions = $trainers->mapWithKeys(fn ($trainer) => [$trainer->id => $trainer->name])->all();
    $activeFilters = $filter->activePanelFilters();
    $isDeactivatedView = $filter->showsDeactivated();

    $filterLabel = function (string $field, mixed $value) use ($employeeOptions, $trainerOptions): string {
        return match ($field) {
            'client_rep' => $value === 'none' ? 'Not Assigned' : ($employeeOptions[$value] ?? $value),
            'assigned_trainer' => $trainerOptions[$value] ?? $value,
            'on_trial' => $value === 'yes' ? 'On trial' : 'Not on trial',
            'interested_in' => collect($value)->map(fn ($interest) => EnquiryOptions::label('interest', $interest))->implode(', '),
            default => EnquiryOptions::label($field, $value) ?? (string) $value,
        };
    };

    $followUpDefaults = [
        'followup_type' => 'enquiry',
        'followup_assigned_to_id' => $currentUserId,
        'followup_response' => 'follow_up_again',
        'followup_contact_type' => 'phone',
    ];
    $reopenFollowUpFor = $errors->any() ? old('followup_enquiry_id') : null;
@endphp

<x-layouts.admin title="Enquiries" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Enquiries</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $isDeactivatedView ? 'Deactivated Enquiries' : 'Enquiries List' }}</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('gym.enquiries.analysis') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="chart" class="size-4" /> View Analysis
            </a>
            <a href="{{ route('gym.enquiries.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Export to CSV
            </a>
            <a href="{{ route('gym.enquiries.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                <x-admin.icon name="plus" class="size-4" /> Add Enquiry
            </a>
        </div>
    </x-slot:header>

    {{-- Status counters --}}
    <div class="flex flex-wrap items-center gap-2">
        @foreach (['open' => ['Open Enquiries', 'bg-indigo-50 text-indigo-700 ring-indigo-600/20'], 'converted' => ['Closed Enquiries', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'], 'lost' => ['Not Interested', 'bg-rose-50 text-rose-700 ring-rose-600/20']] as $status => [$label, $tone])
            <a href="{{ route('gym.enquiries.index', ['status' => $status]) }}" @class(['inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium ring-1 ring-inset hover:opacity-80', $tone, 'ring-2' => ! $isDeactivatedView && $filter->get('status') === $status])>
                {{ $label }} <span class="rounded-full bg-white/70 px-1.5 text-xs tabular-nums">{{ $statusCounts[$status] ?? 0 }}</span>
            </a>
        @endforeach
        <span class="mx-1 hidden h-5 w-px bg-slate-200 sm:block"></span>
        @if ($isDeactivatedView)
            <a href="{{ route('gym.enquiries.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">&larr; Back to active enquiries</a>
        @else
            <a href="{{ route('gym.enquiries.index', ['view' => 'deactivated']) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Deactivated Enquiries</a>
        @endif
    </div>

    {{-- Staff summary --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-900">Enquiries added by staff</h2>
            <span class="text-xs text-slate-500">{{ $filter->dateRangeLabel() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-12 px-5 py-2.5">#</th>
                        <th scope="col" class="px-5 py-2.5">Staff Name</th>
                        <th scope="col" class="px-5 py-2.5 text-right">Total Enquiries (Open &amp; Not Interested) Added</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($staffSummary as $row)
                        <tr>
                            <td class="px-5 py-2.5 text-slate-500 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-5 py-2.5 font-medium text-slate-900">{{ $row['name'] }}</td>
                            <td class="px-5 py-2.5 text-right text-slate-700 tabular-nums">{{ $row['total'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-4 text-center text-sm text-slate-500">No enquiries added in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white">
        {{-- Search, date range and filters --}}
        <form id="enquiry-filters" method="GET" action="{{ route('gym.enquiries.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4">
            @if ($isDeactivatedView)
                <input type="hidden" name="view" value="deactivated">
            @endif

            <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                <div class="relative flex-1 lg:max-w-md">
                    <label for="enquiry-search" class="sr-only">Search enquiries</label>
                    <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="enquiry-search" type="search" name="search" value="{{ $filter->search() }}" placeholder="Search by mobile number, email or name" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                </div>

                <label for="period" class="sr-only">Date range</label>
                <select id="period" name="period" data-submit-unless="custom" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    @foreach (EnquiryFilter::periods() as $key => $period)
                        <option value="{{ $key }}" @selected($filter->period() === $key)>{{ $period['label'] }}@if ($period['from']) ({{ $period['from']->format('d M') }} - {{ $period['to']->format('d M Y') }})@endif</option>
                    @endforeach
                </select>

                <div data-show-if="period=custom" @class(['flex items-center gap-2', 'hidden' => $filter->period() !== 'custom'])>
                    <label for="from" class="sr-only">From</label>
                    <input id="from" type="date" name="from" value="{{ $filter->get('from') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    <span class="text-xs text-slate-400">to</span>
                    <label for="to" class="sr-only">To</label>
                    <input id="to" type="date" name="to" value="{{ $filter->get('to') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                </div>

                <div class="flex gap-2">
                    <button type="button" data-dialog-open="filters-dialog" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        <x-admin.icon name="settings" class="size-4" /> Filters
                        @if ($activeFilters)
                            <span class="rounded-full bg-indigo-600 px-1.5 text-xs text-white tabular-nums">{{ count($activeFilters) }}</span>
                        @endif
                    </button>
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
                </div>
            </div>

            @if ($activeFilters)
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($activeFilters as $field => $value)
                        <a href="{{ $withQuery([$field => null]) }}" class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                            {{ $filterLabel($field, $value) }}
                            <x-admin.icon name="x" class="size-3" />
                            <span class="sr-only">Remove filter</span>
                        </a>
                    @endforeach
                    <a href="{{ route('gym.enquiries.index', array_filter(['view' => $isDeactivatedView ? 'deactivated' : null])) }}" class="text-xs font-medium text-slate-500 hover:text-slate-700">Clear all</a>
                </div>
            @endif

            {{-- Filter panel --}}
            <dialog id="filters-dialog" class="m-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Filters</h2>
                        <p class="text-sm text-slate-500">Select any of the following and click Apply Filter.</p>
                    </div>
                    <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close filters">
                        <x-admin.icon name="x" />
                    </button>
                </div>
                <div class="grid max-h-[65vh] grid-cols-1 gap-4 overflow-y-auto p-5 sm:grid-cols-2 lg:grid-cols-3">
                    <x-form.select name="source_promotion" label="Source of Promotion" :options="EnquiryOptions::for('source_promotion')" :value="$filter->get('source_promotion')" placeholder="All" />
                    <x-form.select name="source_enquiry" label="Source of Enquiry" :options="EnquiryOptions::for('source_enquiry')" :value="$filter->get('source_enquiry')" placeholder="All" />
                    <x-form.select name="gender" label="Gender" :options="EnquiryOptions::for('gender')" :value="$filter->get('gender')" placeholder="All" />
                    <x-form.select name="age_band" label="Members by Age" :options="EnquiryOptions::for('age_band')" :value="$filter->get('age_band')" placeholder="All ages" />
                    <x-form.select name="convertibility" label="Lead Type" :options="EnquiryOptions::for('convertibility')" :value="$filter->get('convertibility')" placeholder="All Convertibility" />
                    <x-form.select name="status" label="Lead Status" :options="EnquiryOptions::for('status')" :value="$filter->get('status')" placeholder="All" />
                    <x-form.select name="client_rep" label="Client Rep" :options="['none' => 'Not Assigned'] + $employeeOptions" :value="$filter->get('client_rep')" placeholder="All Staff" />
                    <x-form.select name="on_trial" label="On Trial" :options="['yes' => 'Yes', 'no' => 'No']" :value="$filter->get('on_trial')" placeholder="All" />
                    <x-form.select name="followup_stage" label="Followup Stage" :options="EnquiryOptions::for('followup_stage')" :value="$filter->get('followup_stage')" placeholder="All Stage" />
                    <x-form.select name="assigned_trainer" label="Assigned Trainer" :options="$trainerOptions" :value="$filter->get('assigned_trainer')" placeholder="All Trainers" />
                    <x-form.select name="date_basis" label="Filter by Date" :options="['created' => 'By Created Date', 'follow_up' => 'By Follow up Date']" :value="$filter->get('date_basis', 'created')" :placeholder="null" />
                    <fieldset class="flex flex-col gap-1.5">
                        <legend class="mb-1.5 text-sm font-medium text-slate-700">Interested In</legend>
                        @foreach (EnquiryOptions::for('interest') as $value => $label)
                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" name="interested_in[]" value="{{ $value }}" @checked(in_array($value, $filter->get('interested_in', []), true)) class="size-4 rounded accent-indigo-600">
                                {{ $label }}
                            </label>
                        @endforeach
                    </fieldset>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                    <a href="{{ route('gym.enquiries.index', array_filter(['view' => $isDeactivatedView ? 'deactivated' : null, 'search' => $filter->search() ?: null])) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Apply Filter</button>
                </div>
            </dialog>
        </form>

        {{-- Bulk actions --}}
        <form id="bulk-form" method="POST" action="{{ route('gym.enquiries.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            @if ($isDeactivatedView)
                <button type="submit" name="action" value="reactivate" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Reactivate</button>
            @else
                <button type="button" data-whatsapp-open data-requires-selection disabled class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-white px-3 py-1.5 text-sm font-medium text-emerald-700 hover:bg-emerald-50 disabled:cursor-not-allowed disabled:opacity-50">
                    <x-admin.icon name="chat" class="size-4" /> Send Customized WhatsApp
                </button>
                <button type="submit" name="action" value="mark_tapped" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Mark as Tapped</button>
                <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected enquiries?" disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Deactivate</button>
            @endif
        </form>

        @if ($enquiries->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="chat" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No enquiries found</p>
                <p class="text-sm text-slate-500">
                    @if ($filter->search() !== '' || $activeFilters || $filter->period() !== 'all')
                        Try a different search, date range or filter.
                    @else
                        New leads you add will show up here.
                    @endif
                </p>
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
                            <th scope="col" class="px-3 py-3">Enquiry Code</th>
                            <th scope="col" class="px-3 py-3">Date of Enquiry</th>
                            <th scope="col" class="px-3 py-3">Name &amp; Number</th>
                            <th scope="col" class="px-3 py-3">Trial Booked</th>
                            <th scope="col" class="px-3 py-3">Remarks</th>
                            <th scope="col" class="px-3 py-3">Handled By</th>
                            <th scope="col" class="px-3 py-3">Source of Enquiry</th>
                            <th scope="col" class="px-3 py-3">Source of Promotion</th>
                            <th scope="col" class="px-3 py-3">Comment</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($enquiries as $enquiry)
                            @php($followUp = $enquiry->latestFollowUp)
                            @php($isOverdue = $followUp && $followUp->next_followup_date->isPast() && ! $followUp->next_followup_date->isToday())
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <label class="sr-only" for="select-{{ $enquiry->id }}">Select {{ $enquiry->customer_name }}</label>
                                    <input id="select-{{ $enquiry->id }}" type="checkbox" name="ids[]" value="{{ $enquiry->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <p class="font-mono text-xs font-medium text-slate-900">{{ $enquiry->code }}</p>
                                    <button type="button" data-copy="{{ $enquiry->code }}" class="mt-1 rounded border border-slate-200 px-1.5 py-0.5 text-[11px] font-medium text-slate-600 hover:bg-slate-100">Copy code</button>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600">
                                    <p>{{ $enquiry->enquiry_date->format('M j, Y') }}</p>
                                    <p class="text-xs text-slate-400">{{ $enquiry->created_at->format('g:i a') }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $enquiry) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $enquiry->customer_name }}</a>
                                    <p class="text-xs whitespace-nowrap text-slate-500">{{ $enquiry->contact_number ?? 'Number not shared' }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        @if ($enquiry->followup_stage)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ EnquiryOptions::label('followup_stage', $enquiry->followup_stage) }}</span>
                                        @endif
                                        <x-admin.status-badge :status="$enquiry->status" />
                                    </div>
                                    <p class="mt-1 text-xs whitespace-nowrap">
                                        <a href="{{ route('gym.enquiries.follow-ups.index', $enquiry) }}" class="text-indigo-600 hover:underline">FollowUp history</a>
                                        <span class="text-slate-300">|</span>
                                        <button type="button" data-follow-up-for="{{ route('gym.enquiries.follow-ups.store', $enquiry) }}" data-follow-up-id="{{ $enquiry->id }}" data-follow-up-name="{{ $enquiry->customer_name }}" class="text-indigo-600 hover:underline">Quick FollowUp</button>
                                    </p>
                                </td>
                                <td class="px-3 py-3">
                                    <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $enquiry->has_trial_booked, 'bg-slate-100 text-slate-600' => ! $enquiry->has_trial_booked])>{{ $enquiry->has_trial_booked ? 'Yes' : 'No' }}</span>
                                </td>
                                <td class="max-w-48 px-3 py-3 text-xs text-slate-600">{{ Str::limit($enquiry->remarks, 80) ?: '—' }}</td>
                                <td class="px-3 py-3 text-slate-700">{{ $enquiry->clientRep?->name ?? 'Not Assigned' }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ EnquiryOptions::label('source_enquiry', $enquiry->source_enquiry) }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ EnquiryOptions::label('source_promotion', $enquiry->source_promotion) }}</td>
                                <td class="max-w-56 px-3 py-3">
                                    @if ($followUp)
                                        <p class="text-xs text-slate-700">{{ Str::limit($followUp->comment, 80) }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <x-admin.status-badge :status="$followUp->convertibility" />
                                            <span @class(['text-xs whitespace-nowrap', 'font-medium text-rose-600' => $isOverdue, 'text-slate-500' => ! $isOverdue])>
                                                Next: {{ $followUp->next_followup_date->isToday() ? 'Today' : $followUp->next_followup_date->format('M j') }}
                                            </span>
                                        </div>
                                    @else
                                        <p class="text-xs text-slate-400">No follow up created for this client</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right">
                                    @include('gym.enquiries.partials.row-actions', ['enquiry' => $enquiry])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 xl:hidden">
                @foreach ($enquiries as $enquiry)
                    @php($followUp = $enquiry->latestFollowUp)
                    <li class="flex gap-3 p-4">
                        <div class="pt-0.5">
                            <label class="sr-only" for="select-card-{{ $enquiry->id }}">Select {{ $enquiry->customer_name }}</label>
                            <input id="select-card-{{ $enquiry->id }}" type="checkbox" name="ids[]" value="{{ $enquiry->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $enquiry) }}" class="block truncate font-medium text-slate-900">{{ $enquiry->customer_name }}</a>
                                    <p class="text-xs text-slate-500">{{ $enquiry->contact_number ?? 'Number not shared' }} · <span class="font-mono">{{ $enquiry->code }}</span></p>
                                </div>
                                @include('gym.enquiries.partials.row-actions', ['enquiry' => $enquiry])
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-admin.status-badge :status="$enquiry->status" />
                                @if ($followUp)
                                    <x-admin.status-badge :status="$followUp->convertibility" />
                                @endif
                                @if ($enquiry->followup_stage)
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">{{ EnquiryOptions::label('followup_stage', $enquiry->followup_stage) }}</span>
                                @endif
                            </div>
                            <dl class="grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                                <div><dt class="text-slate-400">Enquired</dt><dd class="text-slate-700">{{ $enquiry->enquiry_date->format('M j, Y') }}</dd></div>
                                <div><dt class="text-slate-400">Handled by</dt><dd class="truncate text-slate-700">{{ $enquiry->clientRep?->name ?? 'Not Assigned' }}</dd></div>
                                <div><dt class="text-slate-400">Source</dt><dd class="truncate text-slate-700">{{ EnquiryOptions::label('source_enquiry', $enquiry->source_enquiry) }}</dd></div>
                                <div><dt class="text-slate-400">Trial booked</dt><dd class="text-slate-700">{{ $enquiry->has_trial_booked ? 'Yes' : 'No' }}</dd></div>
                            </dl>
                            <p class="text-xs text-slate-600">
                                @if ($followUp)
                                    {{ Str::limit($followUp->comment, 100) }} · <span class="text-slate-500">Next {{ $followUp->next_followup_date->format('M j') }}</span>
                                @else
                                    <span class="text-slate-400">No follow up created for this client</span>
                                @endif
                            </p>
                            <p class="text-xs">
                                <a href="{{ route('gym.enquiries.follow-ups.index', $enquiry) }}" class="text-indigo-600">FollowUp history</a>
                                <span class="text-slate-300">|</span>
                                <button type="button" data-follow-up-for="{{ route('gym.enquiries.follow-ups.store', $enquiry) }}" data-follow-up-id="{{ $enquiry->id }}" data-follow-up-name="{{ $enquiry->customer_name }}" class="text-indigo-600">Quick FollowUp</button>
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($enquiries->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $enquiries->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $enquiries->total() }} {{ Str::plural('enquiry', $enquiries->total()) }} · {{ $filter->dateRangeLabel() }}
        </div>
    </section>

    {{-- Quick follow-up dialog --}}
    <dialog
        id="follow-up-dialog"
        @if ($reopenFollowUpFor) data-open-on-load @endif
        class="m-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm"
    >
        <form method="POST" action="{{ $reopenFollowUpFor ? route('gym.enquiries.follow-ups.store', $reopenFollowUpFor) : '#' }}" novalidate>
            @csrf
            <input type="hidden" name="followup_enquiry_id" value="{{ $reopenFollowUpFor }}">
            <input type="hidden" name="followup_enquiry_name" value="{{ $reopenFollowUpFor ? old('followup_enquiry_name') : '' }}">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Schedule Follow Up</h2>
                    <p class="text-sm text-slate-500" data-follow-up-title>{{ $reopenFollowUpFor ? old('followup_enquiry_name') : '' }}</p>
                </div>
                <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                    <x-admin.icon name="x" />
                </button>
            </div>
            <div class="grid max-h-[65vh] grid-cols-1 gap-4 overflow-y-auto p-5 sm:grid-cols-2 xl:grid-cols-3">
                @include('gym.enquiries.partials.follow-up-fields', [
                    'typeOptions' => EnquiryOptions::for('followup_type'),
                    'values' => $followUpDefaults,
                ])
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Confirm</button>
            </div>
        </form>
    </dialog>

    @include('gym.enquiries.partials.whatsapp-dialog')
</x-layouts.admin>
