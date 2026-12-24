@php
    $card = $dark ? 'border-slate-800 bg-slate-900' : 'border-slate-200 bg-white';
@endphp

<x-layouts.site title="PACKAGES" :site="$site" :dark="$dark" :contact="$contact" :timings="$timings" nav>
    <h1 class="text-2xl font-semibold">Packages</h1>

    @foreach (['general' => 'General', 'personal' => 'Personal'] as $group => $heading)
        <section class="mt-6" aria-labelledby="packages-{{ $group }}">
            <h2 id="packages-{{ $group }}" class="text-xs font-semibold tracking-widest uppercase opacity-60">{{ $heading }}</h2>
            @if ($packages[$group]->isEmpty())
                <p class="mt-3 text-sm opacity-60">No {{ mb_strtolower($heading) }} packages yet.</p>
            @else
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($packages[$group] as $plan)
                        <div class="rounded-xl border p-4 {{ $card }}">
                            <p class="font-semibold uppercase">{{ $plan->name }}</p>
                            <p class="mt-1 text-sm opacity-70">{{ $plan->tenure_label }}</p>
                            <p class="mt-3 text-xl font-semibold text-indigo-500">₹ {{ number_format((float) $plan->total_price, 2) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    <a href="{{ route('site.enquiry.create', [$branch->publicCode(), 'client-rep-optional']) }}" class="mt-8 inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Enquire now</a>
</x-layouts.site>
