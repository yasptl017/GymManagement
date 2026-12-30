<section id="how-it-works" class="scroll-mt-20 bg-slate-950 py-16 text-white sm:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <h2 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $c['heading'] }}</h2>
            @if ($c['subheading'])
                <p class="mt-4 text-base leading-7 text-slate-300">{{ $c['subheading'] }}</p>
            @endif
        </div>
        <ol @class(['mt-12 grid gap-5', 'md:grid-cols-2' => count($c['items']) === 2 || count($c['items']) === 4, 'md:grid-cols-3' => count($c['items']) === 3 || count($c['items']) > 4])>
            @foreach ($c['items'] as $item)
                <li class="rounded-2xl border border-white/10 bg-white/5 p-6">
                    <span class="flex size-10 items-center justify-center rounded-full bg-indigo-500 text-sm font-semibold">{{ $loop->iteration }}</span>
                    <h3 class="mt-4 text-lg font-semibold">{{ $item['title'] }}</h3>
                    @if ($item['text'])
                        <p class="mt-2 text-sm leading-6 text-slate-300">{{ $item['text'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
