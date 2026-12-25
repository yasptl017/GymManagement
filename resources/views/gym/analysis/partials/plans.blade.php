{{-- Plan insights: each plan group's plans, then the total. Needs $plans and $columns (figure key => header). --}}
@php
    $moneyColumns = collect(array_keys($columns))->filter(fn (string $key): bool => in_array($key, ['billing', 'received', 'balance'], true))->keys()->all();
    $cells = fn (array $row): array => collect($columns)->map(fn (string $header, string $key) => $row[$key])->values()->all();
@endphp

<x-analysis.section title="Plan insights">
    @foreach ($plans as $group => $data)
        @if ($group === 'Total')
            <x-analysis.table :headers="['All Plans', ...array_values($columns)]" :rows="['Total' => $cells($data['summary'])]" :money="$moneyColumns" class="border-t border-slate-200" />
        @else
            <h3 class="border-t border-slate-200 bg-slate-50/60 px-5 py-2 text-sm font-semibold text-slate-800 first:border-t-0">{{ $group }}</h3>
            <x-analysis.table :headers="['Plan', ...array_values($columns)]" :rows="array_map($cells, $data['plans'])" :money="$moneyColumns" :empty="'No '.$group.' subscriptions.'" />
        @endif
    @endforeach
</x-analysis.section>
