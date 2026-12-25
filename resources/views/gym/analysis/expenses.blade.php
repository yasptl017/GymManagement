@php
    use Illuminate\Support\Carbon;

    $months = collect($monthly)->mapWithKeys(fn (array $row, int $month): array => [Carbon::create($year, $month)->format('F') => [$row['count'], $row['salary'], $row['vendor'], $row['total']]])->all();
    $months['Total'] = [collect($monthly)->sum('count'), collect($monthly)->sum('salary'), collect($monthly)->sum('vendor'), collect($monthly)->sum('total')];
    $parts = collect($monthly)->mapWithKeys(fn (array $row, int $month): array => [Carbon::create($year, $month)->format('F') => [...$row['parts'], $row['total']]])->all();
    $range = fn (array $side): string => $side['from']->format('d M Y').' – '.$side['to']->format('d M Y');
    $amounts = fn (array $rows): array => collect($rows)->map(fn ($amount) => [$amount])->all();
@endphp

<x-analysis.page title="Expense Analysis" :branch="$selectedBranch" hint="Salary is payroll and expenses in the Salary category; everything else is vendor spending.">
    <x-slot:filters>
        @include('gym.analysis.partials.year')
        @include('gym.analysis.partials.sides-filters')
    </x-slot:filters>

    <x-analysis.stats :items="collect($averages)->map(fn ($amount, $label) => ['label' => $label, 'value' => '₹'.number_format($amount, 2), 'hint' => (string) $year])->values()->all()" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-analysis.section :title="'Expenses by month, '.$year">
            <x-analysis.table :headers="['Month', 'Entries', 'Salary', 'Vendor', 'Total']" :rows="$months" :money="[1, 2, 3]" />
        </x-analysis.section>
        <x-analysis.section title="Month-wise breakdown" hint="Spending in each third of the month.">
            <x-analysis.table :headers="['Month', '1st–10th', '11th–20th', '21st–31st', 'Total']" :rows="$parts" :money="true" />
        </x-analysis.section>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        @foreach ($sides as $key => $side)
            <div class="flex min-w-0 flex-col gap-6">
                <x-analysis.section :title="($key === 'this' ? 'This' : 'That').' · Expenses'" :hint="$range($side)">
                    <x-analysis.table :headers="['Expense', 'Amount']" :rows="$amounts($side['totals'])" :money="true" />
                </x-analysis.section>
                <x-analysis.section title="Salary expenses" :hint="$range($side)">
                    <x-analysis.table :headers="['Paid To', 'Amount']" :rows="$amounts($side['salary'])" :money="true" />
                </x-analysis.section>
                <x-analysis.section title="Staff expense by role" :hint="$range($side)">
                    <x-analysis.table :headers="['Role', 'Amount']" :rows="$amounts($side['staff'])" :money="true" />
                </x-analysis.section>
                <x-analysis.section title="Trainer expense by trainer type" :hint="$range($side)">
                    <x-analysis.table :headers="['Trainer Type', 'Amount']" :rows="$amounts($side['trainers'])" :money="true" />
                </x-analysis.section>
                <x-analysis.section title="Vendor-wise expenses" :hint="$range($side)">
                    <x-analysis.table :headers="['Vendor', 'Amount']" :rows="$amounts($side['vendors'])" :money="true" empty="No vendor expenses in this range." />
                </x-analysis.section>
            </div>
        @endforeach
    </div>
</x-analysis.page>
