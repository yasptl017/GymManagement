@php
    $range = $from->format('F d, Y').' - '.$to->format('F d, Y');
@endphp

<x-analysis.page title="Sales Leaderboard" :branch="$selectedBranch" :hint="'Collections by bill rep and bills by client rep, '.$range.'.'">
    <x-slot:filters>
        @include('gym.analysis.partials.billing-filters')
    </x-slot:filters>

    <x-analysis.stats class="xl:grid-cols-4" :items="collect($totals)->map(fn ($amount, $label) => ['label' => $label, 'value' => '₹'.number_format($amount, 2)])->values()->all()" />

    <x-analysis.section :title="'Bills according to bill rep ('.$range.')'" hint="Amount collected. The target is the bill rep's highest target for the month the range starts in.">
        <x-admin.bar-list :rows="collect($leaders)->map(fn ($row) => $row['collected'])->all()" class="p-5" empty="No collections in this range." />
        <x-analysis.table
            :headers="['Staff Name', 'PT Renewal', 'PT New', 'Gym Renewal', 'Gym New', 'Highest Target Assigned', 'Total Collection (Target Achieved)', 'Target Achieved (%)']"
            :rows="$leaders"
            :money="[0, 1, 2, 3, 4, 5]"
            class="border-t border-slate-200"
            empty="No collections in this range."
        />
    </x-analysis.section>

    <x-analysis.section :title="'Bills according to client rep ('.$range.')'" hint="Billed amount.">
        <x-admin.bar-list :rows="collect($clientReps)->map(fn ($row) => $row['total'])->all()" :series="2" class="p-5" empty="No bills in this range." />
        <x-analysis.table :headers="['Staff Name', 'PT Renewal', 'PT New', 'Gym Renewal', 'Gym New', 'Total Amount']" :rows="$clientReps" :money="true" class="border-t border-slate-200" empty="No bills in this range." />
    </x-analysis.section>
</x-analysis.page>
