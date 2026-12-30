@php
    $featuredId = $c['featured_plan'] ?: ($plans->count() >= 3 ? $plans->values()[intdiv($plans->count(), 2)]->id : null);
@endphp
<section id="pricing" class="scroll-mt-20 bg-slate-50 py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <h2 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $c['heading'] }}</h2>
            @if ($c['subheading'])
                <p class="mt-4 text-base leading-7 text-slate-600">{{ $c['subheading'] }}</p>
            @endif
        </div>

        @if ($plans->isEmpty())
            <div class="mx-auto mt-10 max-w-2xl rounded-2xl border border-slate-200 bg-white p-8 text-center">
                <p class="text-base text-slate-600">{{ $c['empty_text'] }}</p>
                <a href="#demo" class="mt-6 inline-flex rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">{{ $c['button_label'] }}</a>
            </div>
        @else
            <div @class(['mx-auto mt-12 grid gap-6', 'max-w-md' => $plans->count() === 1, 'max-w-4xl md:grid-cols-2' => $plans->count() === 2, 'md:grid-cols-2 lg:grid-cols-3' => $plans->count() >= 3])>
                @foreach ($plans as $plan)
                    @php($featured = $plan->id === $featuredId)
                    <article @class([
                        'relative flex flex-col rounded-2xl p-7',
                        'bg-indigo-600 text-white shadow-xl shadow-indigo-200 ring-1 ring-indigo-600' => $featured,
                        'border border-slate-200 bg-white' => ! $featured,
                    ])>
                        @if ($featured)
                            <span class="absolute -top-3 left-7 rounded-full bg-amber-400 px-3 py-1 text-xs font-semibold text-amber-950">Most Popular</span>
                        @endif
                        <h3 class="text-lg font-semibold">{{ $plan->name }}</h3>
                        @if ($plan->description)
                            <p @class(['mt-2 text-sm leading-6', 'text-indigo-100' => $featured, 'text-slate-600' => ! $featured])>{{ $plan->description }}</p>
                        @endif
                        <p class="mt-6 flex items-baseline gap-1">
                            <span class="text-4xl font-semibold tracking-tight">₹{{ number_format((float) $plan->price) }}</span>
                            <span @class(['text-sm', 'text-indigo-100' => $featured, 'text-slate-500' => ! $featured])>/ {{ strtolower($plan->durationLabel()) }}</span>
                        </p>
                        <ul @class(['mt-6 flex flex-1 flex-col gap-2.5 text-sm', 'text-indigo-50' => $featured, 'text-slate-700' => ! $featured])>
                            <li class="flex gap-2"><span aria-hidden="true">✓</span>{{ $plan->max_branches ? $plan->max_branches.' '.str('branch')->plural($plan->max_branches) : 'Unlimited branches' }}</li>
                            <li class="flex gap-2"><span aria-hidden="true">✓</span>{{ $plan->max_members ? 'Up to '.number_format($plan->max_members).' members' : 'Unlimited members' }}</li>
                            @foreach ($c['included'] as $point)
                                <li class="flex gap-2"><span aria-hidden="true">✓</span>{{ $point }}</li>
                            @endforeach
                        </ul>
                        <a href="#demo" @class([
                            'mt-8 inline-flex justify-center rounded-lg px-4 py-2.5 text-sm font-semibold',
                            'bg-white text-indigo-700 hover:bg-indigo-50' => $featured,
                            'bg-indigo-600 text-white hover:bg-indigo-500' => ! $featured,
                        ])>{{ $c['button_label'] }}</a>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($c['note'])
            <p class="mt-8 text-center text-sm text-slate-500">{{ $c['note'] }}</p>
        @endif
    </div>
</section>
