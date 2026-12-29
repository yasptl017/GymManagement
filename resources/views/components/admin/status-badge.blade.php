@props(['status'])

@php
    $styles = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'suspended' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'expiring' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'expired' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'closed' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'open' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
        'converted' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'lost' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'hot' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'warm' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'cold' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'expected' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
        'successful' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'unpitched' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'upcoming' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'none' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium capitalize ring-1 ring-inset', $styles[$status] ?? 'bg-slate-50 text-slate-700 ring-slate-600/20']) }}>
    <span class="size-1.5 rounded-full bg-current"></span>
    {{ $slot->isEmpty() ? $status : $slot }}
</span>
