@php
    use Illuminate\Support\Carbon;

    $months = collect($monthly)->mapWithKeys(fn (array $row, int $month): array => [Carbon::create($year, $month)->format('F') => [
        $row['enquiries'], $row['same_month'].' (₹'.number_format($row['same_month_amount'], 2).')', $row['overall'].' (₹'.number_format($row['overall_amount'], 2).')',
        $row['gym'], $row['gym_rate'].'%', $row['pt'],
    ]])->all();
    $range = fn (array $side): string => $side['from']->format('d M Y').' – '.$side['to']->format('d M Y');
    $counts = fn (array $rows): array => collect($rows)->map(fn ($count) => [$count])->all();
@endphp

<x-analysis.page title="Conversion Analysis" :branch="$selectedBranch" hint="A conversion is a client's first paid membership (not a renewal or free trial).">
    <x-slot:filters>
        @include('gym.analysis.partials.year')
        @include('gym.analysis.partials.sides-filters')
    </x-slot:filters>

    <x-analysis.stats class="xl:grid-cols-3" :items="[['label' => 'Overall Enquiry to Member Conversion Ratio', 'value' => $ratio.'%', 'hint' => 'All enquiries so far']]" />

    <x-analysis.section :title="'Conversions by month, '.$year" hint="Same month: the enquiry was made and converted that month.">
        <x-analysis.table :headers="['Month', 'Total Enquiries', 'Conversions in Same Month', 'Overall Conversions', 'Gym Conversions', 'Conversion % (Gym)', 'PT Conversions']" :rows="$months" />
    </x-analysis.section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        @foreach ($sides as $key => $side)
            <div class="flex min-w-0 flex-col gap-6">
                <x-analysis.stats class="md:grid-cols-3 xl:grid-cols-3" :items="[
                    ['label' => ($key === 'this' ? 'This' : 'That').' · Conversions', 'value' => $side['total'], 'hint' => $range($side)],
                    ['label' => 'Male', 'value' => $side['male']],
                    ['label' => 'Female', 'value' => $side['female']],
                ]" />
                <x-analysis.section title="Conversion source" :hint="$range($side)">
                    <x-analysis.table :headers="['Source', 'Conversions']" :rows="$counts($side['sources'])" />
                </x-analysis.section>
                <x-analysis.section title="Conversion follow-ups" hint="Follow-up calls each converted client had.">
                    <x-admin.bar-list :rows="$side['follow_ups']" :series="$key === 'this' ? 1 : 2" class="p-5" empty="No conversions in this range." />
                </x-analysis.section>
            </div>
        @endforeach
    </div>
</x-analysis.page>
