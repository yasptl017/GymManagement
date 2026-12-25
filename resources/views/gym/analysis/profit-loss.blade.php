@php
    use Illuminate\Support\Carbon;

    $month = fn (int $number): string => Carbon::create($year, $number)->format('F');
    $overview = collect($collection)->mapWithKeys(fn (array $row, int $number): array => [$month($number) => [$row['total'], $expenses[$number]['total'], round($row['total'] - $expenses[$number]['total'], 2)]])->all();
    $overview['Total'] = [$totals['collection'], $totals['expense'], $totals['profit']];
    $collected = collect($collection)->mapWithKeys(fn (array $row, int $number): array => [$month($number) => [$row['new'], $row['renewal'], $row['total']]])->all();
    $collected['Total'] = [collect($collection)->sum('new'), collect($collection)->sum('renewal'), $totals['collection']];
    $spent = collect($expenses)->mapWithKeys(fn (array $row, int $number): array => [$month($number) => [$row['salary'], $row['vendor'], $row['total']]])->all();
    $spent['Total'] = [collect($expenses)->sum('salary'), collect($expenses)->sum('vendor'), $totals['expense']];
@endphp

<x-analysis.page title="Profit & Loss Analysis" :branch="$selectedBranch" hint="Amounts received against expenses.">
    <x-slot:filters>
        @include('gym.analysis.partials.year')
    </x-slot:filters>

    <x-analysis.stats class="xl:grid-cols-3" :items="[
        ['label' => 'Total Collection', 'value' => '₹'.number_format($totals['collection'], 2), 'hint' => (string) $year],
        ['label' => 'Total Expense', 'value' => '₹'.number_format($totals['expense'], 2), 'hint' => (string) $year],
        ['label' => $totals['profit'] < 0 ? 'Loss' : 'Profit', 'value' => '₹'.number_format(abs($totals['profit']), 2), 'hint' => (string) $year],
    ]" />

    <x-analysis.section :title="'Profit & loss by month, '.$year">
        <x-analysis.table :headers="['Month', 'Collection', 'Expense', 'Profit / Loss']" :rows="$overview" :money="true" />
    </x-analysis.section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-analysis.section title="Monthly collection breakdown">
            <x-analysis.table :headers="['Month', 'New', 'Renewal', 'Total']" :rows="$collected" :money="true" />
        </x-analysis.section>
        <x-analysis.section title="Monthly expense breakdown">
            <x-analysis.table :headers="['Month', 'Salary', 'Vendor', 'Total']" :rows="$spent" :money="true" />
        </x-analysis.section>
    </div>
</x-analysis.page>
