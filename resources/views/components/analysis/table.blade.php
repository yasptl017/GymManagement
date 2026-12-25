@props([
    'headers' => [],
    'rows' => [],
    'money' => [],
    'empty' => 'Nothing to show for this range.',
])

@php
    /**
     * @var list<string> $headers  The first header names the row labels.
     * @var array<string, array<int|string, mixed>> $rows  Row label => cell values, in header order.
     * @var list<int>|true $money  Value columns (counted from 0) shown as rupees, or true for all.
     */
    $format = function (mixed $value, int $column) use ($money): string {
        if (! is_int($value) && ! is_float($value)) {
            return (string) $value;
        }

        return $money === true || in_array($column, $money, true) ? '₹'.number_format($value, 2) : number_format($value, is_float($value) && floor($value) != $value ? 1 : 0);
    };
@endphp

<div {{ $attributes->class('overflow-x-auto') }}>
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
            <tr>
                @foreach ($headers as $index => $header)
                    <th scope="col" @class(['px-5 py-2.5 whitespace-nowrap', 'text-right' => $index > 0])>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $label => $cells)
                <tr @class(['bg-slate-50/60 font-semibold' => $label === 'Total'])>
                    <th scope="row" class="px-5 py-2.5 font-medium whitespace-nowrap text-slate-900">{{ $label }}</th>
                    @foreach (array_values($cells) as $column => $value)
                        <td class="px-5 py-2.5 text-right whitespace-nowrap text-slate-700 tabular-nums">{{ $format($value, $column) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}" class="px-5 py-8 text-center text-slate-500">{{ $empty }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
