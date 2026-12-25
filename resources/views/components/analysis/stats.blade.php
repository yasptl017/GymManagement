@props(['items' => []])

@php
    /** @var list<array{label: string, value: string|int|float, hint?: string, url?: string}> $items */
@endphp

<div {{ $attributes->class('grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5') }}>
    @foreach ($items as $item)
        <{{ isset($item['url']) ? 'a' : 'div' }} @isset($item['url']) href="{{ $item['url'] }}" @endisset @class(['rounded-xl border border-slate-200 bg-white p-5', 'hover:border-slate-300 hover:shadow-xs' => isset($item['url'])])>
            <p class="truncate text-sm text-slate-500" title="{{ $item['label'] }}">{{ $item['label'] }}</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $item['value'] }}</p>
            @isset($item['hint'])
                <p class="text-xs text-slate-500">{{ $item['hint'] }}</p>
            @endisset
        </{{ isset($item['url']) ? 'a' : 'div' }}>
    @endforeach
</div>
