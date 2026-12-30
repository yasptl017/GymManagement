<section class="bg-white py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            @if ($c['eyebrow'])
                <p class="text-sm font-semibold text-indigo-600">{{ $c['eyebrow'] }}</p>
            @endif
            <h2 class="mt-2 text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $c['heading'] }}</h2>
        </div>
        <div class="mt-12 flex flex-col gap-6">
            @foreach ($c['items'] as $item)
                <article class="grid gap-6 rounded-3xl border border-slate-200 bg-gradient-to-br from-white to-indigo-50/60 p-6 sm:p-10 lg:grid-cols-5 lg:items-center">
                    <div class="lg:col-span-3">
                        <span class="text-sm font-semibold text-indigo-600">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-2 text-2xl font-semibold tracking-tight">{{ $item['title'] }}</h3>
                        @if ($item['text'])
                            <p class="mt-3 text-base leading-7 text-slate-600">{{ $item['text'] }}</p>
                        @endif
                    </div>
                    @if ($item['points'])
                        <ul class="flex flex-col gap-3 lg:col-span-2">
                            @foreach ($item['points'] as $point)
                                <li class="flex items-start gap-3 rounded-xl bg-white p-3 text-sm font-medium text-slate-700 shadow-sm ring-1 ring-slate-200">
                                    <svg class="mt-0.5 size-4 shrink-0 text-indigo-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
