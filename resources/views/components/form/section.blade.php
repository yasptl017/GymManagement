@props(['title', 'description' => null, 'icon' => null])

<section {{ $attributes->class(['rounded-xl border border-slate-200 bg-white']) }}>
    <div class="flex items-start gap-3 border-b border-slate-200 px-5 py-4">
        @if ($icon)
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                <x-admin.icon :name="$icon" class="size-5" />
            </span>
        @endif
        <div>
            <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
            @if ($description)
                <p class="text-sm text-slate-500">{{ $description }}</p>
            @endif
        </div>
    </div>
    <div class="grid grid-cols-1 gap-x-5 gap-y-4 p-5 sm:grid-cols-2 xl:grid-cols-3">
        {{ $slot }}
    </div>
</section>
