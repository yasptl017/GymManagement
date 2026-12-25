@php
    use Illuminate\Support\Carbon;

    $chart = fn (string $key): array => collect($figures['monthly'])->map(fn (array $month, int $number): array => [
        'label' => Carbon::create($year, $number)->format('M'),
        'title' => Carbon::create($year, $number)->format('F Y'),
        'value' => $month[$key],
    ])->values()->all();
    $split = fn (array $row): string => "Men {$row['male']} · Women {$row['female']}";
    $stats = [
        ['label' => 'Members', 'value' => $figures['members']['total'], 'hint' => $split($figures['members']), 'url' => route('gym.members.index')],
        ['label' => 'Live Members', 'value' => $figures['live']['total'], 'hint' => $split($figures['live']), 'url' => route('gym.members.index', ['member_status' => 'live'])],
        ['label' => 'New Members', 'value' => $figures['new'], 'hint' => 'First membership in the last 30 days'],
        ...collect($figures['bounced'])->map(fn (int $count, string $label): array => ['label' => "Bounced {$label}", 'value' => $count, 'hint' => 'Membership ended, not renewed'])->values()->all(),
    ];
@endphp

<x-analysis.page title="Members Analysis" :branch="$selectedBranch" hint="Members are clients with a closed enquiry or a subscription.">
    <x-slot:filters>
        @include('gym.analysis.partials.year')
        @include('gym.analysis.partials.client-filters')
    </x-slot:filters>

    <x-analysis.stats :items="$stats" class="xl:grid-cols-4" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-analysis.section :title="'New active members, '.$year" hint="Members whose first membership started that month.">
            <x-admin.column-chart :columns="$chart('new')" unit="members" class="p-5" />
        </x-analysis.section>
        <x-analysis.section :title="'All active members, '.$year" hint="Members with a membership running at any time that month.">
            <x-admin.column-chart :columns="$chart('active')" unit="members" class="p-5" />
        </x-analysis.section>
    </div>

    <x-analysis.section title="Members status" :hint="'Live members: active ones checked in within the last '.\App\Support\ClientAnalysis::REGULAR_DAYS.' days.'">
        <x-analysis.table :headers="['Status', 'Total', 'Male', 'Female', 'Other']" :rows="$figures['status']" />
    </x-analysis.section>

    <x-analysis.demographics :genders="$figures['genders']" :ages="$figures['ages']" :levels="$figures['levels']" what="live members" />
</x-analysis.page>
