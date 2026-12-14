@props([
    'columns' => [],
    'unit' => 'enquiries',
])

@php
    /** @var list<array{label: string, title: string, value: int}> $columns  Short axis label, tooltip title, value. */
    $values = array_column($columns, 'value');
    $peak = $values ? max($values) : 0;

    $magnitude = 10 ** floor(log10(max($peak, 4) / 4));
    $step = collect([1, 2, 5, 10])->map(fn (int $factor): float => $factor * $magnitude)->first(fn (float $step): bool => $step * 4 >= $peak);
    $top = max($step, ceil($peak / $step) * $step);
    $ticks = range(0, $top, $step);
    $peakIndex = $peak > 0 ? array_search($peak, $values, true) : null;
@endphp

<div {{ $attributes->class('flex gap-2') }}>
    <div class="relative h-56 w-8 shrink-0 text-right text-[11px] text-slate-400 tabular-nums" aria-hidden="true">
        @foreach ($ticks as $tick)
            <span class="absolute right-0 translate-y-1/2" style="bottom: {{ $tick / $top * 100 }}%">{{ $tick }}</span>
        @endforeach
    </div>

    <div class="min-w-0 flex-1">
        <div class="relative h-56 border-b border-slate-300">
            @foreach ($ticks as $tick)
                @if ($tick > 0)
                    <span class="absolute inset-x-0 border-t border-slate-100" style="bottom: {{ $tick / $top * 100 }}%" aria-hidden="true"></span>
                @endif
            @endforeach

            <div class="absolute inset-0 grid gap-0.5" style="grid-template-columns: repeat({{ max(1, count($columns)) }}, minmax(0, 1fr))">
                @foreach ($columns as $index => $column)
                    <div
                        tabindex="0"
                        data-tip-value="{{ $column['value'] }} {{ $column['value'] === 1 ? Str::singular($unit) : $unit }}"
                        data-tip-label="{{ $column['title'] }}"
                        aria-label="{{ $column['title'] }}: {{ $column['value'] }} {{ $unit }}"
                        class="group relative flex h-full items-end justify-center rounded-sm outline-none hover:bg-slate-50 focus-visible:bg-slate-50 focus-visible:ring-2 focus-visible:ring-indigo-500/40"
                    >
                        @if ($column['value'] > 0)
                            <span class="bg-series-1 relative w-full max-w-10 rounded-t group-hover:brightness-110 group-focus-visible:brightness-110" style="height: {{ $column['value'] / $top * 100 }}%">
                                @if ($index === $peakIndex)
                                    <span class="absolute -top-5 left-1/2 -translate-x-1/2 text-xs font-semibold text-slate-900 tabular-nums">{{ $column['value'] }}</span>
                                @endif
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-1.5 grid gap-0.5 text-center text-[11px] text-slate-500" style="grid-template-columns: repeat({{ max(1, count($columns)) }}, minmax(0, 1fr))" aria-hidden="true">
            @foreach ($columns as $column)
                <span class="truncate">{{ $column['label'] }}</span>
            @endforeach
        </div>
    </div>
</div>
