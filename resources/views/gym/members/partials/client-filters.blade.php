{{--
    Search, entry dates and filter panel of the My Members and Client DataBase lists.
    Needs $filter (ClientFilter), $route (the list's route name), $fields (the panel fields to offer),
    $employeeOptions and $trainerOptions.
--}}
@php
    use App\Support\ClientFilter;
    use App\Support\EnquiryOptions;
    use App\Support\MembershipPlanOptions;

    $query = request()->query();
    $withQuery = fn (array $changes): string => route($route, array_filter([...$query, ...$changes, 'page' => null], fn ($value) => $value !== null && $value !== ''));
    $batchOptions = \App\Models\Batch::query()->whereIn('branch_id', app(\App\Support\BranchContext::class)->branches()->pluck('id'))->orderBy('name')->pluck('name', 'id')->all();
    $planOptions = app(\App\Support\BranchContext::class)->gymOrFail()->membershipPlans()->orderBy('name')->get(['id', 'name', 'deactivated_at'])->mapWithKeys(fn ($plan) => [$plan->id => $plan->name.($plan->deactivated_at ? ' (deactivated)' : '')])->all();
    $activeFilters = $filter->activePanelFilters();
    $isDeactivatedView = $filter->showsDeactivated();

    $filterLabel = fn (string $field, mixed $value): string => match ($field) {
        'client_rep' => $value === 'none' ? 'Not Assigned' : ($employeeOptions[$value] ?? $value),
        'assigned_trainer' => $trainerOptions[$value] ?? $value,
        'member_status' => ClientFilter::MEMBER_STATUSES[$value] ?? $value,
        'client_type' => ClientFilter::CLIENT_TYPES[$value] ?? $value,
        'service' => MembershipPlanOptions::categories()[$value] ?? $value,
        'batch' => $value === 'none' ? 'No Batch' : ($batchOptions[$value] ?? $value),
        'plan' => $planOptions[$value] ?? $value,
        'level' => \App\Support\Demographics::LEVELS[(int) $value] ?? $value,
        'segment' => ClientFilter::SEGMENTS[$value] ?? $value,
        default => EnquiryOptions::label($field, $value) ?? (string) $value,
    };
@endphp

<form id="client-filters" method="GET" action="{{ route($route) }}" class="flex flex-col gap-3 border-b border-slate-200 p-4">
    @if ($isDeactivatedView)
        <input type="hidden" name="view" value="deactivated">
    @endif

    <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
        <div class="relative flex-1 lg:max-w-md">
            <label for="client-search" class="sr-only">Search</label>
            <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input id="client-search" type="search" name="search" value="{{ $filter->search() }}" placeholder="Search by Mobile Number or Email Address" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        </div>

        <div class="flex items-center gap-2">
            <label for="from" class="text-xs text-slate-500">From</label>
            <input id="from" type="date" name="from" value="{{ $filter->get('from') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            <label for="to" class="text-xs text-slate-500">To</label>
            <input id="to" type="date" name="to" value="{{ $filter->get('to') }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
        </div>

        <div class="flex gap-2">
            <button type="button" data-dialog-open="client-filters-dialog" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="settings" class="size-4" /> Filters
                @if ($activeFilters)
                    <span class="rounded-full bg-indigo-600 px-1.5 text-xs text-white tabular-nums">{{ count($activeFilters) }}</span>
                @endif
            </button>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
        </div>
    </div>
    <x-form.error name="to" />

    @if ($activeFilters)
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($activeFilters as $field => $value)
                <a href="{{ $withQuery([$field => null]) }}" class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                    {{ $filterLabel($field, $value) }}
                    <x-admin.icon name="x" class="size-3" />
                    <span class="sr-only">Remove filter</span>
                </a>
            @endforeach
            <a href="{{ route($route, array_filter(['view' => $isDeactivatedView ? 'deactivated' : null])) }}" class="text-xs font-medium text-slate-500 hover:text-slate-700">Clear all</a>
        </div>
    @endif

    <dialog id="client-filters-dialog" class="m-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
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
            @foreach ($fields as $field)
                @switch($field)
                    @case('source_promotion')
                        <x-form.select name="source_promotion" label="Source of Promotion" :options="EnquiryOptions::for('source_promotion')" :value="$filter->get('source_promotion')" placeholder="All" />
                        @break
                    @case('gender')
                        <x-form.select name="gender" label="Gender" :options="EnquiryOptions::for('gender')" :value="$filter->get('gender')" placeholder="All" />
                        @break
                    @case('employment_status')
                        <x-form.select name="employment_status" label="Employment Type" :options="EnquiryOptions::for('employment_status')" :value="$filter->get('employment_status')" placeholder="All" />
                        @break
                    @case('convertibility')
                        <x-form.select name="convertibility" label="Lead Type" :options="EnquiryOptions::for('convertibility')" :value="$filter->get('convertibility')" placeholder="All Convertibility" />
                        @break
                    @case('client_rep')
                        <x-form.select name="client_rep" label="Client Rep" :options="['none' => 'Not Assigned'] + $employeeOptions" :value="$filter->get('client_rep')" placeholder="All Staff" />
                        @break
                    @case('assigned_trainer')
                        <x-form.select name="assigned_trainer" label="Assigned Trainer" :options="$trainerOptions" :value="$filter->get('assigned_trainer')" placeholder="All Trainers" />
                        @break
                    @case('member_status')
                        <x-form.select name="member_status" label="Members Status" :options="ClientFilter::MEMBER_STATUSES" :value="$filter->get('member_status')" placeholder="All Members" />
                        @break
                    @case('service')
                        <x-form.select name="service" label="Services" :options="MembershipPlanOptions::offered()" :value="$filter->get('service')" placeholder="All Service" />
                        @break
                    @case('batch')
                        <x-form.select name="batch" label="Batch List" :options="['none' => 'Not Assigned'] + $batchOptions" :value="$filter->get('batch')" placeholder="All Batch" />
                        @break
                    @case('plan')
                        <x-form.select name="plan" label="Memberships" :options="$planOptions" :value="$filter->get('plan')" placeholder="All Membership" />
                        @break
                    @case('age_band')
                        <x-form.select name="age_band" label="Members by Age" :options="EnquiryOptions::for('age_band')" :value="$filter->get('age_band')" placeholder="All Ages" />
                        @break
                    @case('level')
                        <x-form.select name="level" label="Members by Level" :options="\App\Support\Demographics::LEVELS" :value="$filter->get('level')" placeholder="All Levels" />
                        @break
                    @case('segment')
                        <x-form.select name="segment" label="Member Status" :options="ClientFilter::SEGMENTS" :value="$filter->get('segment')" placeholder="All Clients" />
                        @break
                    @case('client_type')
                        <x-form.select name="client_type" label="Client Type" :options="ClientFilter::CLIENT_TYPES" :value="$filter->get('client_type')" placeholder="All Clients" />
                        @break
                @endswitch
            @endforeach
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
            <a href="{{ route($route, array_filter(['view' => $isDeactivatedView ? 'deactivated' : null, 'search' => $filter->search() ?: null])) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Apply Filter</button>
        </div>
    </dialog>
</form>
