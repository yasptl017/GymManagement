@php
    $present = $traffic['present'];
    $stats = [
        ['label' => 'Present Check-ins', 'value' => $present['total'], 'hint' => "Men {$present['male']} · Women {$present['female']} · Other {$present['other']}", 'url' => route('gym.attendance-reports.clients', ['current_traffic' => 1])],
        ['label' => 'Current Traffic Rate', 'value' => $traffic['rate'] === null ? '—' : $traffic['rate'].'%', 'hint' => $traffic['capacity'] > 0 ? 'Of '.$traffic['capacity'].' capacity' : 'Set a capacity in Fitness Center'],
        ['label' => 'Total Traffic', 'value' => number_format($traffic['total']), 'hint' => 'Check-ins, last 30 days'],
        ['label' => 'Unique Check-ins', 'value' => number_format($traffic['unique']), 'hint' => 'Clients, last 30 days'],
        ['label' => 'Average Check-ins', 'value' => $traffic['average'], 'hint' => 'Per client, last 30 days'],
    ];
@endphp

<x-analysis.page title="Traffic Analysis" :branch="$selectedBranch">
    <x-slot:filters>
        @include('gym.analysis.partials.client-filters')
        <x-form.select name="week" label="Weekly Data" :options="['current' => 'Current Week', 'last' => 'Last Week']" :value="$week" :placeholder="null" class="w-40" />
    </x-slot:filters>

    <x-analysis.stats :items="$stats" />

    <x-analysis.section title="Traffic stats" :hint="'Last 30 days · '.$traffic['per_day'].' check-ins per day on average'">
        <div class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-2">
            <div>
                <h3 class="mb-3 text-sm font-medium text-slate-700">By gender</h3>
                <x-admin.bar-list :rows="['Male' => $traffic['genders']['male'], 'Female' => $traffic['genders']['female'], 'Other' => $traffic['genders']['other']]" empty="No check-ins in the last 30 days." />
            </div>
            <div>
                <h3 class="mb-3 text-sm font-medium text-slate-700">By part of the day</h3>
                <x-admin.bar-list :rows="$traffic['dayparts']" :series="2" empty="No check-ins in the last 30 days." />
                <p class="mt-2 text-xs text-slate-500">Morning 5am–12pm · Afternoon 12–5pm · Evening 5–9pm · Late Night 9pm–5am</p>
            </div>
        </div>
        <div class="border-t border-slate-200 p-5">
            <h3 class="mb-3 text-sm font-medium text-slate-700">Check-ins by date</h3>
            <x-admin.column-chart :columns="$traffic['daily']" unit="check-ins" />
        </div>
    </x-analysis.section>

    <x-analysis.demographics :genders="$traffic['genders']" :ages="$traffic['ages']" :levels="$traffic['levels']" what="check-ins" />

    <x-analysis.section :title="($week === 'last' ? 'Last' : 'Current').' week by day'">
        <x-analysis.table :headers="['Day', 'Date', 'Total', 'Male', 'Female', 'Other', 'Gender Not Specified']" :rows="collect($traffic['week'])->map(fn ($day) => [\Illuminate\Support\Carbon::parse($day['date'])->format('d M'), $day['total'], $day['male'], $day['female'], $day['other'], $day['unspecified']])->all()" />
    </x-analysis.section>
</x-analysis.page>
