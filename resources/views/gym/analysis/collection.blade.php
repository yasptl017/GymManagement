@php
    $repOptions = ['none' => 'Not Assigned'] + $employees->pluck('name', 'id')->all();
    $range = fn (array $side): string => $side['from']->format('d M Y').' – '.$side['to']->format('d M Y');
@endphp

<x-analysis.page title="Collection Analysis" :branch="$selectedBranch" hint="Amounts received (payments less refunds), compared across two date ranges.">
    <x-slot:filters>
        @include('gym.analysis.partials.sides-filters')
    </x-slot:filters>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        @foreach ($sides as $key => $side)
            <div class="flex min-w-0 flex-col gap-6">
                <x-analysis.section :title="($key === 'this' ? 'This' : 'That').' · Services'" :hint="$range($side)">
                    <x-analysis.table :headers="['Service', 'New Membership', 'Renewal', 'Total']" :rows="$side['services']" :money="true" />
                </x-analysis.section>
                <x-analysis.section title="Mode of payments" :hint="$range($side)">
                    <x-analysis.table :headers="['Payment Mode', 'Amount']" :rows="collect($side['modes'])->map(fn ($amount) => [$amount])->all()" :money="true" />
                </x-analysis.section>
                <x-analysis.section title="Mode of promotion" :hint="$range($side)">
                    <x-analysis.table :headers="['Source', 'Amount']" :rows="collect($side['sources'])->map(fn ($amount) => [$amount])->all()" :money="true" />
                </x-analysis.section>
            </div>
        @endforeach
    </div>
</x-analysis.page>
