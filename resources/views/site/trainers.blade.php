@php
    $card = $dark ? 'border-slate-800 bg-slate-900' : 'border-slate-200 bg-white';
@endphp

<x-layouts.site title="TRAINERS" :site="$site" :dark="$dark" :contact="$contact" :timings="$timings" nav>
    <h1 class="text-2xl font-semibold">Trainers</h1>

    @if ($trainers->isEmpty())
        <p class="mt-4 text-sm opacity-60">Our trainers will be listed here soon.</p>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($trainers as $trainer)
                @php($name = trim($trainer->first_name.' '.$trainer->last_name) ?: $trainer->user?->name)
                <div class="overflow-hidden rounded-xl border {{ $card }}">
                    @if ($trainer->photo_path)
                        <img src="{{ route('site.trainer-photo', [$branch->publicCode(), $trainer]) }}" alt="{{ $name }}" loading="lazy" class="aspect-square w-full object-cover">
                    @else
                        <div class="flex aspect-square w-full items-center justify-center bg-indigo-600/10 text-3xl font-semibold text-indigo-500">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</div>
                    @endif
                    <div class="p-4">
                        <p class="font-semibold">{{ $name }}</p>
                        @if ($trainer->experience_years)
                            <p class="mt-0.5 text-sm opacity-70">{{ $trainer->experience_years }} yrs experience</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-layouts.site>
