@php
    use Illuminate\Support\Carbon;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $repOptions = ['none' => 'Not Assigned'] + $employeeOptions;

    $sideMeta = [
        'this' => ['label' => 'This', 'series' => 1, 'dot' => 'bg-series-1'],
        'that' => ['label' => 'That', 'series' => 2, 'dot' => 'bg-series-2'],
    ];

    $comparisonQuery = collect($sides)->flatMap(fn (array $side, string $key): array => [
        "{$key}_from" => $side['from']->toDateString(),
        "{$key}_to" => $side['to']->toDateString(),
        "{$key}_rep" => $side['rep'],
    ])->filter()->all();

    /**
     * Rows of both sides aligned to the same labels, ordered by their combined count.
     *
     * @return array{this: array<string, int>, that: array<string, int>, max: int}
     */
    $aligned = function (string $key, bool $sortByCount = false, int $limit = 10) use ($sides): array {
        $labels = collect(array_keys($sides['this']['data'][$key]))
            ->merge(array_keys($sides['that']['data'][$key]))
            ->unique()
            ->when($sortByCount, fn ($labels) => $labels->sortByDesc(fn (string $label): int => ($sides['this']['data'][$key][$label] ?? 0) + ($sides['that']['data'][$key][$label] ?? 0)))
            ->values();

        $shown = $labels->take($limit);
        $rows = fn (string $side): array => $shown
            ->mapWithKeys(fn (string $label): array => [$label => $sides[$side]['data'][$key][$label] ?? 0])
            ->when($labels->count() > $limit, fn ($rows) => $rows->put('Other', $labels->slice($limit)->sum(fn (string $label): int => $sides[$side]['data'][$key][$label] ?? 0)))
            ->all();

        $thisRows = $rows('this');
        $thatRows = $rows('that');

        return ['this' => $thisRows, 'that' => $thatRows, 'max' => max([1, ...array_values($thisRows), ...array_values($thatRows)])];
    };

    $genderRows = $aligned('gender');
    $sourceRows = $aligned('sources', sortByCount: true);
    $followUpRows = $aligned('follow_ups');

    $conversionRows = collect($sides)->map(fn (array $side): array => [
        'Closed' => $side['data']['conversions']['converted'],
        'Open' => $side['data']['conversions']['open'],
        'Not Interested' => $side['data']['conversions']['lost'],
    ])->all();
    $conversionMax = max(1, ...array_merge(...array_map('array_values', array_values($conversionRows))));

    $monthColumns = collect($monthly)->map(fn (int $count, int $month): array => [
        'label' => Carbon::create($year, $month)->format('M'),
        'title' => Carbon::create($year, $month)->format('F Y'),
        'value' => $count,
    ])->values()->all();

    $stats = [
        ['label' => 'Total Enquiries', 'value' => $overview['total'], 'url' => route('gym.enquiries.index')],
        ['label' => 'Open', 'value' => $overview['open'], 'url' => route('gym.enquiries.index', ['status' => 'open'])],
        ['label' => 'Closed', 'value' => $overview['converted'], 'url' => route('gym.enquiries.index', ['status' => 'converted'])],
        ['label' => 'Not Interested', 'value' => $overview['lost'], 'url' => route('gym.enquiries.index', ['status' => 'lost'])],
        ['label' => 'New (last 30 days)', 'value' => $overview['new_last_30_days'], 'url' => route('gym.enquiries.index', ['period' => 'last_30_days'])],
    ];

    $genderLabels = \App\Support\EnquiryOptions::for('gender');
    $statusRows = ['all' => 'Total Enquiries', 'open' => 'Open Enquiries', 'converted' => 'Closed Enquiries', 'lost' => 'Not Interested Enquiries'];
@endphp

<x-layouts.admin title="Enquiry Analysis" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.enquiries.index') }}" class="hover:text-slate-700">Enquiries</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Analysis</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Enquiry Analysis</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <a href="{{ route('gym.enquiries.index') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="chat" class="size-4" /> List Enquiries
        </a>
    </x-slot:header>

    {{-- Headline numbers --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <div class="col-span-2 rounded-xl border border-indigo-200 bg-indigo-50/60 p-5 md:col-span-1">
            <p class="text-sm text-indigo-700">Average Enquiries Per Month</p>
            <p class="mt-1 text-3xl font-semibold text-slate-900 tabular-nums">{{ $overview['average_per_month'] }}</p>
            <p class="text-xs text-slate-500">Over the last 12 months</p>
        </div>
        @foreach ($stats as $stat)
            <a href="{{ $stat['url'] }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 hover:shadow-xs">
                <p class="truncate text-sm text-slate-500">{{ $stat['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $stat['value'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
        {{-- Open enquiries by age --}}
        <section class="rounded-xl border border-slate-200 bg-white xl:col-span-2">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Open enquiries by age</h2>
                <p class="text-sm text-slate-500">Days since the enquiry was made.</p>
            </div>
            <x-admin.bar-list :rows="$overview['open_by_age']" class="p-5" empty="No open enquiries." />
        </section>

        {{-- Status by gender --}}
        <section class="rounded-xl border border-slate-200 bg-white xl:col-span-3">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Enquiries by gender</h2>
                <p class="text-sm text-slate-500">All active enquiries, by lead status.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-2.5">Status</th>
                            @foreach ($genderLabels as $label)
                                <th scope="col" class="px-5 py-2.5 text-right">{{ $label }}</th>
                            @endforeach
                            <th scope="col" class="px-5 py-2.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($statusRows as $status => $label)
                            <tr @class(['font-medium' => $status === 'all'])>
                                <th scope="row" class="px-5 py-2.5 font-medium text-slate-900">{{ $label }}</th>
                                @foreach ($genderLabels as $gender => $genderLabel)
                                    <td class="px-5 py-2.5 text-right text-slate-700 tabular-nums">{{ $genderByStatus[$status][$gender] }}</td>
                                @endforeach
                                <td class="px-5 py-2.5 text-right text-slate-900 tabular-nums">{{ array_sum($genderByStatus[$status]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    {{-- Month-wise graph --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.enquiries.analysis') }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            @foreach ($comparisonQuery as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <div>
                <h2 class="text-base font-semibold text-slate-900">Enquiry month-wise graph</h2>
                <p class="text-sm text-slate-500">{{ array_sum($monthly) }} {{ Str::plural('enquiry', array_sum($monthly)) }} in {{ $year }}</p>
            </div>
            <label for="year" class="sr-only">Year</label>
            <select id="year" name="year" data-submit-unless="" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                @foreach ($years as $option)
                    <option value="{{ $option }}" @selected($option === $year)>Year {{ $option }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white">Show</button></noscript>
        </form>

        <div class="p-5">
            <x-admin.column-chart :columns="$monthColumns" />
        </div>

        <div class="border-t border-slate-200 px-5 py-4">
            <h3 class="mb-3 text-sm font-semibold text-slate-900">Monthly Enquiries</h3>
            <dl class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-6 2xl:grid-cols-12">
                @foreach ($monthColumns as $column)
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <dt class="text-xs text-slate-500">{{ $column['title'] }}</dt>
                        <dd class="text-lg font-semibold text-slate-900 tabular-nums">{{ $column['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- This v/s That --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">This v/s That Comparison</h2>
            <p class="text-sm text-slate-500">Compare two date ranges or two client reps. The analysis below uses both.</p>
        </div>
        <form method="GET" action="{{ route('gym.enquiries.analysis') }}" class="flex flex-col gap-4 p-5">
            <input type="hidden" name="year" value="{{ $year }}">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach ($sides as $key => $side)
                    <fieldset class="rounded-lg border border-slate-200 p-4">
                        <legend class="flex items-center gap-2 px-1 text-sm font-semibold text-slate-900">
                            <span class="{{ $sideMeta[$key]['dot'] }} size-2.5 rounded-sm"></span> {{ $sideMeta[$key]['label'] }}
                        </legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <x-form.input type="date" :name="$key.'_from'" label="From" :value="$side['from']->toDateString()" />
                            <x-form.input type="date" :name="$key.'_to'" label="To" :value="$side['to']->toDateString()" />
                            <x-form.select :name="$key.'_rep'" label="Client Rep" :options="$repOptions" :value="$side['rep']" placeholder="All Staff" />
                        </div>
                    </fieldset>
                @endforeach
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ route('gym.enquiries.analysis', ['year' => $year]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Compare</button>
            </div>
        </form>
    </section>

    @foreach ([
        ['title' => 'Enquiry Gender Analysis', 'rows' => $genderRows],
        ['title' => 'Enquiry Source Analysis', 'subtitle' => 'By source of promotion.', 'rows' => $sourceRows],
        ['title' => 'Enquiry Conversions From Enquiries', 'rows' => ['this' => $conversionRows['this'], 'that' => $conversionRows['that'], 'max' => $conversionMax], 'conversions' => true],
        ['title' => 'Enquiry Followup Analysis', 'subtitle' => 'Enquiries by number of follow ups.', 'rows' => $followUpRows],
    ] as $chart)
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ $chart['title'] }}</h2>
                @isset($chart['subtitle'])
                    <p class="text-sm text-slate-500">{{ $chart['subtitle'] }}</p>
                @endisset
            </div>
            <div class="grid grid-cols-1 divide-y divide-slate-100 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                @foreach ($sides as $key => $side)
                    <div class="flex flex-col gap-4 p-5">
                        @include('gym.enquiries.partials.analysis-side', ['meta' => $sideMeta[$key], 'side' => $side, 'repOptions' => $repOptions])
                        @if ($chart['conversions'] ?? false)
                            <p class="text-sm text-slate-500"><span class="text-2xl font-semibold text-slate-900 tabular-nums">{{ $side['data']['conversions']['rate'] }}%</span> converted</p>
                        @endif
                        <x-admin.bar-list :rows="$chart['rows'][$key]" :max="$chart['rows']['max']" :series="$sideMeta[$key]['series']" />
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">Enquiry Location Analysis</h2>
            <p class="text-sm text-slate-500">Top 10 cities.</p>
        </div>
        <div class="grid grid-cols-1 divide-y divide-slate-100 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
            @foreach ($sides as $key => $side)
                <div class="flex flex-col gap-4 p-5">
                    @include('gym.enquiries.partials.analysis-side', ['meta' => $sideMeta[$key], 'side' => $side, 'repOptions' => $repOptions])
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs font-medium tracking-wide text-slate-500 uppercase">
                            <tr>
                                <th scope="col" class="py-2">Location</th>
                                <th scope="col" class="py-2 text-right">Enquiry Count</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($side['data']['locations'] as $location => $count)
                                <tr>
                                    <td class="py-2 text-slate-700">{{ $location }}</td>
                                    <td class="py-2 text-right font-medium text-slate-900 tabular-nums">{{ $count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="py-4 text-center text-slate-500">No enquiries in this range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.admin>
