@props([
    'rows' => [],
    'max' => null,
    'series' => 1,
    'empty' => 'No enquiries in this range.',
])

@php
    /** @var array<string, int|float> $rows  Label => value. Pass a shared $max to compare lists side by side. */
    $scale = max(1, $max ?? (count($rows) ? max($rows) : 0));
    $fill = $series === 2 ? 'bg-series-2' : 'bg-series-1';
@endphp

@if ((float) array_sum($rows) === 0.0)
    <p {{ $attributes->class('py-6 text-center text-sm text-slate-500') }}>{{ $empty }}</p>
@else
    <ul {{ $attributes->class('flex flex-col gap-2') }}>
        @foreach ($rows as $label => $value)
            <li class="grid grid-cols-[minmax(0,7.5rem)_1fr_auto] items-center gap-3 rounded-md px-1 py-0.5 text-sm hover:bg-slate-50">
                <span class="truncate text-slate-600" title="{{ $label }}">{{ $label }}</span>
                <span class="h-3 overflow-hidden" aria-hidden="true">
                    <span class="{{ $fill }} block h-full rounded-r" style="width: {{ $value > 0 ? max(1.5, $value / $scale * 100) : 0 }}%"></span>
                </span>
                <span class="min-w-8 text-right font-medium text-slate-900 tabular-nums">{{ $value }}</span>
            </li>
        @endforeach
    </ul>
@endif
