@props(['title', 'hint' => null])

<section {{ $attributes->class('min-w-0 rounded-xl border border-slate-200 bg-white') }}>
    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-200 px-5 py-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
            @if ($hint)
                <p class="text-sm text-slate-500">{{ $hint }}</p>
            @endif
        </div>
        {{ $aside ?? '' }}
    </div>
    {{ $slot }}
</section>
