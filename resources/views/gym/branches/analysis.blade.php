@php
    use App\Support\AccountOptions;

    $money = fn (float|int $value): string => '₹'.number_format($value, 2);
    $moneyKeys = ['today_collection', 'yesterday_collection', 'collection', 'balance', 'billing'];
@endphp

<x-layouts.admin title="Branch Analysis" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Branch Analysis</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Branch Analysis Listing</h1>
            <p class="mt-1 text-sm text-slate-500">
                Collections and billing for {{ $from && $to ? $from->format('M j, Y').' – '.$to->format('M j, Y') : 'all dates' }}. Today's and yesterday's figures and balances are always current.
            </p>
        </div>
        <a href="{{ route('gym.branches.analysis', [...request()->query(), 'export' => 1]) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> Export to Excel
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.branches.analysis') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 lg:flex-row lg:flex-wrap lg:items-center">
            <label for="period" class="sr-only">Period</label>
            <select id="period" name="period" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                @foreach (AccountOptions::PERIODS as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <div data-show-if="period=Custom" @class(['flex items-center gap-2', 'hidden' => $period !== 'Custom'])>
                <label class="text-xs text-slate-500" for="from">From</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
                <label class="text-xs text-slate-500" for="to">To</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
            </div>
            <label for="search" class="sr-only">Search branches</label>
            <input id="search" type="search" name="search" value="{{ $search }}" placeholder="Search branch" class="rounded-lg border border-slate-200 px-3 py-2 text-sm lg:w-56">
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Submit</button>
            <x-form.error name="to" />
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Branch Name</th>
                        <th scope="col" class="px-4 py-3">Area</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Open Enquiries</th>
                        <th scope="col" class="px-4 py-3 text-right">Today's New Enquiries</th>
                        <th scope="col" class="px-4 py-3 text-right">Yesterday's New Enquiries</th>
                        <th scope="col" class="px-4 py-3 text-right">Today's Collection</th>
                        <th scope="col" class="px-4 py-3 text-right">Yesterday's Collection</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Collection</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Balance Amount</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Billing Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $row['area'] }}</td>
                            @foreach (['open_enquiries', 'today_enquiries', 'yesterday_enquiries', ...$moneyKeys] as $key)
                                <td class="px-4 py-3 text-right whitespace-nowrap text-slate-700 tabular-nums">{{ in_array($key, $moneyKeys, true) ? $money($row[$key]) : number_format($row[$key]) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-12 text-center text-sm text-slate-500">No branches match the search.</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->count() > 1)
                    <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-semibold text-slate-900">
                        <tr>
                            <td class="px-4 py-3" colspan="2">Total</td>
                            @foreach (['open_enquiries', 'today_enquiries', 'yesterday_enquiries', ...$moneyKeys] as $key)
                                <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ in_array($key, $moneyKeys, true) ? $money($rows->sum($key)) : number_format($rows->sum($key)) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</x-layouts.admin>
