{{-- Heading of one side of the "This v/s That" comparison. --}}
<div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
    <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
        <span class="{{ $meta['dot'] }} size-2.5 rounded-sm" aria-hidden="true"></span>
        {{ $meta['label'] }}
        <span class="font-normal text-slate-500">{{ $side['from']->format('d M Y') }} – {{ $side['to']->format('d M Y') }}</span>
    </p>
    <p class="text-xs text-slate-500">
        {{ $side['rep'] ? ($repOptions[$side['rep']] ?? 'Unknown') : 'All Staff' }} · {{ $side['data']['total'] }} {{ Str::plural('enquiry', $side['data']['total']) }}
    </p>
</div>
