@php
    $card = $dark ? 'border-slate-800 bg-slate-900' : 'border-slate-200 bg-white';
@endphp

<x-layouts.site title="ABOUT" :site="$site" :dark="$dark" :contact="$contact" :timings="$timings" nav>
    <h1 class="text-2xl font-semibold">About</h1>

    <section class="mt-4 rounded-xl border p-5 {{ $card }}" aria-labelledby="about-us">
        <h2 id="about-us" class="text-lg font-semibold">{{ $branch->name }}</h2>
        @if ($branch->profile['tagline'] ?? null)
            <p class="mt-1 text-sm opacity-70">{{ $branch->profile['tagline'] }}</p>
        @endif
        <p class="mt-3 text-sm leading-relaxed whitespace-pre-line">{{ $description ?: 'Details about us will be added soon.' }}</p>
    </section>

    @if ($facilities !== [])
        <section class="mt-6" aria-labelledby="facilities">
            <h2 id="facilities" class="text-xs font-semibold tracking-widest uppercase opacity-60">Facilities</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($facilities as $facility)
                    <li class="rounded-full border px-3 py-1 text-sm {{ $card }}">{{ $facility }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-6" aria-labelledby="timings">
        <h2 id="timings" class="text-xs font-semibold tracking-widest uppercase opacity-60">Timings</h2>
        <div class="mt-3 overflow-x-auto rounded-xl border {{ $card }}">
            <table class="min-w-full text-sm">
                <tbody>
                    @foreach ($timings['days'] as $day => $hours)
                        <tr @class(['border-t' => ! $loop->first, 'border-slate-800' => $dark, 'border-slate-200' => ! $dark])>
                            <th scope="row" class="px-4 py-2 text-left font-medium">{{ $day }}</th>
                            <td class="px-4 py-2">{{ $hours }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($contact['address'] !== '')
        <section class="mt-6" aria-labelledby="address">
            <h2 id="address" class="text-xs font-semibold tracking-widest uppercase opacity-60">Address</h2>
            <p class="mt-2 text-sm">{{ $contact['address'] }}</p>
        </section>
    @endif
</x-layouts.site>
