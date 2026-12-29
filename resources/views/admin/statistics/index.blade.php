@php
    $chart = fn (string $key): array => array_map(fn (array $month): array => ['label' => $month['label'], 'title' => $month['title'], 'value' => (int) round($month[$key])], $monthly);
    $query = fn (array $changes): array => array_filter([...request()->only(['period', 'from', 'to', 'sort']), ...$changes], fn ($value) => $value !== null && $value !== '');
    $columns = ['branches' => 'Branches', 'members' => 'Members', 'live_members' => 'Live Members', 'memberships_sold' => 'Memberships Sold', 'enquiries' => 'Enquiries', 'collected' => 'Collected', 'check_ins' => 'Check-ins', 'staff' => 'Staff & Trainers'];
    $sortable = ['members', 'live_members', 'memberships_sold', 'enquiries', 'collected', 'check_ins'];
    $format = fn (string $key, $value): string => $key === 'collected' ? '₹'.number_format($value, 2) : number_format($value);
    $range = $from || $to ? ($from?->format('d M Y') ?? 'Start').' – '.($to?->format('d M Y') ?? 'Today') : 'All time';
@endphp

<x-layouts.admin title="Statistics">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">Statistics</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Platform statistics</h1>
            <p class="mt-1 text-sm text-slate-500">Memberships sold, enquiries, collections and check-ins cover {{ $range }}. Branches, members, live members and staff are as of today.</p>
        </div>
        <a href="{{ route('admin.statistics.index', $query(['export' => 1])) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Export CSV</a>
    </x-slot:header>

    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
        <x-form.select name="period" label="Period" :options="\App\Support\AccountOptions::PERIODS" :value="$period" :placeholder="null" />
        <div data-show-if="period=Custom" @class(['flex flex-wrap items-end gap-3', 'hidden' => $period !== 'Custom'])>
            <x-form.input name="from" label="From" type="date" :value="$filters['from'] ?? null" />
            <x-form.input name="to" label="To" type="date" :value="$filters['to'] ?? null" />
        </div>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Show</button>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($columns as $key => $label)
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-xl font-semibold text-slate-900 tabular-nums">{{ $format($key, $totals[$key]) }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        @foreach (['gyms' => ['New gyms', 'gyms'], 'memberships' => ['Memberships sold by all gyms', 'memberships'], 'collected' => ['Collected by all gyms (₹)', 'rupees'], 'platform' => ['Software revenue (₹)', 'rupees']] as $key => [$title, $unit])
            <section class="rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2><p class="text-sm text-slate-500">Last 12 months.</p></div>
                <x-admin.column-chart :columns="$chart($key)" :unit="$unit" class="p-5" />
            </section>
        @endforeach
    </div>

    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-base font-semibold text-slate-900">Gyms compared</h2><p class="text-sm text-slate-500">Click a column to sort.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr>
                    <th class="px-4 py-3">Gym</th>
                    @foreach ($columns as $key => $label)
                        <th class="px-4 py-3 text-right">
                            @if (in_array($key, $sortable, true))
                                <a href="{{ route('admin.statistics.index', $query(['sort' => $key])) }}" @class(['hover:text-slate-900', 'text-indigo-700' => $sort === $key])>{{ $label }}@if ($sort === $key) ↓@endif</a>
                            @else
                                {{ $label }}
                            @endif
                        </th>
                    @endforeach
                    <th class="px-4 py-3">Last Activity</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('admin.gyms.show', $row['gym']) }}" class="font-medium text-indigo-700 hover:underline">{{ $row['gym']->name }}</a>@if ($row['gym']->isSuspended())<span class="block text-xs text-rose-600">suspended</span>@endif</td>
                            @foreach ($columns as $key => $label)
                                <td class="px-4 py-3 text-right text-slate-700 tabular-nums">{{ $format($key, $row[$key]) }}</td>
                            @endforeach
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $row['last_activity']?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-6 py-16 text-center text-slate-500">No gyms yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.admin>
