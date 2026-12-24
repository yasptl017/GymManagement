@php
    $card = $dark ? 'border-slate-800 bg-slate-900' : 'border-slate-200 bg-white';
@endphp

<x-layouts.site :title="$heading" :site="$site" :dark="$dark" :contact="$contact" :timings="$timings" nav>
    <h1 class="text-2xl font-semibold">{{ $heading }}</h1>

    @forelse ($items as $item)
        <article class="mt-4 rounded-xl border p-5 {{ $card }}">
            <h2 class="font-semibold">{{ $item->title }}</h2>
            @if ($item->event_at)
                <p class="mt-0.5 text-xs opacity-60">{{ $item->event_at->format('d M Y') }}</p>
            @endif
            <p class="mt-2 text-sm whitespace-pre-line">{{ $item->description }}</p>
        </article>
    @empty
        <p class="mt-4 text-sm opacity-60">Nothing here yet.</p>
    @endforelse
</x-layouts.site>
