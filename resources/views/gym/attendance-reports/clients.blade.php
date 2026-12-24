@php
    $title = $leaderboard ? 'Client Check-ins Leaderboard' : 'Traffic Customer Listing';
    $pageRoute = $leaderboard ? 'gym.attendance-reports.leaderboard' : 'gym.attendance-reports.clients';
    $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';
    $buttonClass = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50';
    $access = app(\App\Support\StaffAccess::class);
@endphp
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3"><h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1><x-admin.branch-scope :branch="$selectedBranch" /></div>
        @if(! $leaderboard && (! $access->isStaff() || $access->has('csv.customer_attendance_listing_page')))
            <a href="{{ route('gym.attendance-reports.clients-export', request()->query()) }}" class="{{ $buttonClass }}">Export to CSV</a>
        @endif
    </x-slot:header>
    @include('gym.attendance-reports.errors')
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route($pageRoute) }}" class="flex flex-wrap items-end gap-3 p-4">
            @foreach($filter->filters as $key => $value)
                @if(! in_array($key, ['search', 'from', 'to', 'period', 'page']) && ! ($leaderboard && $key === 'gender'))
                    @foreach(is_array($value) ? $value : [$value] as $item)<input type="hidden" name="{{ $key }}{{ is_array($value) ? '[]' : '' }}" value="{{ $item }}">@endforeach
                @endif
            @endforeach
            <div class="min-w-56 flex-1"><label for="search" class="mb-2 block text-sm font-medium">Search</label><input id="search" name="search" type="search" value="{{ $filter->get('search') }}" placeholder="Search by Name or Mobile Number or Email" class="{{ $inputClass }}"></div>
            @if(! $leaderboard)
                <div><label for="period" class="mb-2 block text-sm font-medium">Date range</label><select name="period" id="period" class="{{ $inputClass }}" data-attendance-period>
                    @foreach(['3' => 'Last 3 Days', '7' => 'Last 7 Days', '14' => 'Last 14 Days', 'custom' => 'Custom'] as $value => $label)<option value="{{ $value }}" @selected($filter->get('period', 'custom') == $value)>{{ $label }}</option>@endforeach
                </select></div>
            @endif
            <div><label for="from" class="mb-2 block text-sm font-medium">From</label><input id="from" type="date" name="from" value="{{ $filter->get('from') }}" class="{{ $inputClass }}" data-attendance-date></div>
            <div><label for="to" class="mb-2 block text-sm font-medium">To</label><input id="to" type="date" name="to" value="{{ $filter->get('to') }}" class="{{ $inputClass }}" data-attendance-date></div>
            @if($leaderboard)
                <div><label for="gender" class="mb-2 block text-sm font-medium">Customer Gender</label><select name="gender[]" id="gender" class="{{ $inputClass }}">
                    <option value="">All Gender</option>
                    @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Others'] as $value => $label)<option value="{{ $value }}" @selected(in_array($value, $filter->get('gender', [])))>{{ $label }}</option>@endforeach
                </select></div>
            @endif
            <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white">Search</button>
            @if(! $leaderboard)<button type="button" data-dialog-open="traffic-filters" class="{{ $buttonClass }}">Traffic Filter</button>@endif
            <a href="{{ route($pageRoute) }}" class="py-2 text-sm text-indigo-600">clear filter</a>
        </form>
        @if(! $leaderboard)
            <div class="flex flex-wrap items-center gap-2 border-t border-slate-200 px-4 py-3 text-sm">
                <span class="font-medium">Filters Applied</span>
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-indigo-700">Fetched Members Checkins({{ $members->total() }})</span>
                @foreach($filter->filters as $key => $value)
                    @if(filled($value) && ! in_array($key, ['page', 'from', 'to', 'period']))
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-600">{{ str($key)->replace('_', ' ')->title() }}: {{ is_array($value) ? implode(', ', $value) : $value }}</span>
                    @endif
                @endforeach
            </div>
        @endif
    </section>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                    @if(! $leaderboard)<th scope="col" class="px-4 py-3"><input type="checkbox" data-select-all aria-label="Select all customers" class="size-4 accent-indigo-600"></th>@endif
                    @foreach($leaderboard ? ['Customer Name', 'Total Check-ins', 'Latest (Check-in - Check-out)', 'Subscription Status'] : ['Customer Picture & Customer Name', 'Fitness center', 'Checkin time', 'Checkout time', 'Checkin Count', 'Subscription Status', 'Membership Plan Name', 'Action'] as $heading)
                        <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse($members as $member)
                    @php
                        $visit = $member->attendances->first();
                        $subscription = $member->subscriptions->firstWhere('status', 'active') ?? $member->subscriptions->first();
                    @endphp
                    <tr>
                    @if($leaderboard)
                        <td class="px-4 py-4 font-medium">{{ $member->customer_name }}</td>
                        <td class="px-4 py-4 font-semibold tabular-nums">{{ $member->checkin_count }}</td>
                        <td class="whitespace-nowrap px-4 py-4">{{ $visit?->checked_in_at?->format('d M Y, h:i A') ?? '—' }} – {{ $visit?->checked_out_at?->format('d M Y, h:i A') ?? '—' }}</td>
                        <td class="px-4 py-4">{{ ucfirst($subscription?->status ?? 'No subscription') }}</td>
                    @else
                        <td class="px-4 py-4"><input type="checkbox" value="{{ $member->id }}" data-select-row aria-label="Select {{ $member->customer_name }}" class="size-4 accent-indigo-600"></td>
                        <td class="px-4 py-4"><div class="flex items-center gap-3"><span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-indigo-50 font-semibold text-indigo-600" aria-hidden="true">{{ mb_substr($member->customer_first_name, 0, 1) }}</span><div class="min-w-36"><p class="font-medium">{{ $member->customer_name }}</p><p class="text-xs text-slate-500">{{ $member->contact_number }}</p></div></div></td>
                        <td class="px-4 py-4">{{ $visit?->branch?->name ?? $member->branch?->name }}</td>
                        <td class="whitespace-nowrap px-4 py-4">{{ $visit?->checked_in_at?->format('d M Y, h:i A') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-4">{{ $visit?->checked_out_at?->format('d M Y, h:i A') ?? '—' }}</td>
                        <td class="px-4 py-4 tabular-nums">{{ $member->checkin_count }}</td>
                        <td class="px-4 py-4">{{ ucfirst($subscription?->status ?? 'No subscription') }}</td>
                        <td class="px-4 py-4">{{ $subscription?->plan_name ?? '—' }}</td>
                        <td class="px-4 py-4">
                            @if($visit && (! $access->isStaff() || $access->has('customer_attendance.delete')))
                                <form method="POST" action="{{ route('gym.attendance-reports.destroy', $visit) }}">@csrf @method('DELETE')<button data-confirm="Delete this attendance record?" class="text-sm text-rose-600 hover:underline">Delete</button></form>
                            @else<span class="text-slate-400">—</span>@endif
                        </td>
                    @endif
                    </tr>
                @empty<tr><td colspan="{{ $leaderboard ? 4 : 9 }}" class="px-5 py-14 text-center text-slate-500">No attendance found for these filters.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $members->links() }}</div>
    </section>
    @if(! $leaderboard)@include('gym.attendance-reports.filters')@endif
</x-layouts.admin>
