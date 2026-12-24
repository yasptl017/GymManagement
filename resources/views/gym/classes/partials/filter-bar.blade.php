{{--
    Date range, batch, category and search filters of a class register.
    Needs $action, $from, $to, $filters, $batches; optional $search (bool), $notAssigned (bool), $sources (bool, adds the check-in type).
--}}
@php
    use App\Support\MembershipPlanOptions;

    $input = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
@endphp

<form method="GET" action="{{ $action }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:flex-wrap lg:items-center">
    @if ($search ?? true)
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by Name or Mobile Number or Email" aria-label="Search" class="{{ $input }} lg:w-64">
    @endif
    <label class="text-xs text-slate-500" for="from">From</label>
    <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $input }}">
    <label class="text-xs text-slate-500" for="to">To</label>
    <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $input }}">
    <label class="sr-only" for="batch">Batch</label>
    <select id="batch" name="batch" class="{{ $input }}">
        <option value="">All Batch</option>
        @if ($notAssigned ?? false)
            <option value="none" @selected(($filters['batch'] ?? null) === 'none')>Not Assigned Members</option>
        @endif
        @foreach ($batches as $batch)
            <option value="{{ $batch->id }}" @selected((string) ($filters['batch'] ?? '') === (string) $batch->id)>{{ $batch->name }}</option>
        @endforeach
    </select>
    <label class="sr-only" for="category">Category</label>
    <select id="category" name="category" class="{{ $input }}">
        <option value="">All Category</option>
        @foreach (MembershipPlanOptions::categories() as $value => $label)
            <option value="{{ $value }}" @selected(($filters['category'] ?? null) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($sources ?? false)
        <label class="sr-only" for="source">Check-in type</label>
        <select id="source" name="source" class="{{ $input }}">
            <option value="">By Both Live &amp; Scan QR</option>
            @foreach (\App\Support\ClassOptions::CHECK_IN_SOURCES as $value => $label)
                <option value="{{ $value }}" @selected(($filters['source'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    @endif
    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
    <x-form.error name="to" />
</form>
