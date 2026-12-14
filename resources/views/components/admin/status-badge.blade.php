@props(['status'])

@php
    $styles = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'suspended' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'expiring' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'expired' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'closed' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium capitalize ring-1 ring-inset', $styles[$status] ?? 'bg-slate-50 text-slate-700 ring-slate-600/20']) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $status }}
</span>
