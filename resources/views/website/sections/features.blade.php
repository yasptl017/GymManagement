<section id="features" class="scroll-mt-20 bg-slate-50 py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            @if ($c['eyebrow'])
                <p class="text-sm font-semibold text-indigo-600">{{ $c['eyebrow'] }}</p>
            @endif
            <h2 class="mt-2 text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $c['heading'] }}</h2>
            @if ($c['subheading'])
                <p class="mt-4 text-base leading-7 text-slate-600">{{ $c['subheading'] }}</p>
            @endif
        </div>
        <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($c['items'] as $item)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-100">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <x-admin.icon :name="$item['icon'] ?: 'shield'" class="size-6" />
                    </span>
                    <h3 class="mt-4 text-base font-semibold">{{ $item['title'] }}</h3>
                    @if ($item['text'])
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $item['text'] }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
