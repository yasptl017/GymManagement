@php
    $code = $branch->publicCode();
    $mode = $dark ? ['mode' => 'dark'] : [];
    $card = $dark ? 'border-slate-800 bg-slate-900 hover:border-indigo-500' : 'border-slate-200 bg-white hover:border-indigo-400';
    $tiles = [
        ['Enquiry', 'Get to know about anything', route('site.enquiry.create', [$code, 'client-rep-optional']), 'chat'],
        ['Packages', 'Find Packages that suits your need', route('site.packages', [$code, ...$mode]), 'credit-card'],
        ['Trainers', 'Get to know our Trainers', route('site.trainers', [$code, ...$mode]), 'dumbbell'],
        ['About Gym', 'Get to know about our Gym', route('site.about', [$code, ...$mode]), 'building'],
    ];
@endphp

<x-layouts.site title="HOME" :site="$site" :dark="$dark" :contact="$contact" :timings="$timings" nav>
    <section aria-labelledby="explore">
        <h2 id="explore" class="text-xs font-semibold tracking-widest uppercase opacity-60">Explore</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($tiles as [$heading, $text, $href, $icon])
                <a href="{{ $href }}" class="group flex items-start gap-3 rounded-xl border p-4 transition-colors {{ $card }}">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-indigo-600/10 text-indigo-500"><x-admin.icon :name="$icon" class="size-5" /></span>
                    <span>
                        <span class="block font-semibold">{{ $heading }}</span>
                        <span class="mt-0.5 block text-sm opacity-70">{{ $text }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mt-8" aria-labelledby="offers">
        <h2 id="offers" class="text-xs font-semibold tracking-widest uppercase opacity-60">Offers</h2>
        @if ($offers->isEmpty())
            <p class="mt-3 text-sm opacity-60">No offers right now.</p>
        @else
            <div class="mt-3 flex snap-x gap-3 overflow-x-auto pb-2">
                @foreach ($offers as $offer)
                    <img src="{{ route('site.image', [$code, $offer]) }}" alt="{{ $offer->name }}" loading="lazy" class="h-44 w-auto shrink-0 snap-start rounded-xl object-cover">
                @endforeach
            </div>
        @endif
    </section>

    <section id="gallery" class="mt-8" aria-labelledby="gallery-heading">
        <h2 id="gallery-heading" class="text-xs font-semibold tracking-widest uppercase opacity-60">Gallery</h2>
        @if ($gallery->isEmpty())
            <p class="mt-3 text-sm opacity-60">No photos yet.</p>
        @else
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($gallery as $image)
                    <a href="{{ route('site.image', [$code, $image]) }}" target="_blank" rel="noopener">
                        <img src="{{ route('site.image', [$code, $image]) }}" alt="{{ $image->name }}" loading="lazy" class="aspect-video w-full rounded-xl object-cover">
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-8" aria-labelledby="video">
        <h2 id="video" class="text-xs font-semibold tracking-widest uppercase opacity-60">Video</h2>
        @if ($video)
            <a href="{{ $video }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                <x-admin.icon name="eye" class="size-4" /> Watch our video
            </a>
        @else
            <p class="mt-3 text-sm opacity-60">No video available</p>
        @endif
    </section>
</x-layouts.site>
