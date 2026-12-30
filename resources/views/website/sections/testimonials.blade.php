@if ($c['items'])
    <section class="bg-white py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="mx-auto max-w-2xl text-center text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $c['heading'] }}</h2>
            <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($c['items'] as $item)
                    <figure class="flex flex-col rounded-2xl border border-slate-200 bg-slate-50 p-6">
                        <div class="flex gap-0.5 text-amber-400" aria-hidden="true">
                            @for ($star = 0; $star < 5; $star++)
                                <svg class="size-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" /></svg>
                            @endfor
                        </div>
                        <blockquote class="mt-4 flex-1 text-sm leading-6 text-slate-700">“{{ $item['quote'] }}”</blockquote>
                        <figcaption class="mt-5 flex items-center gap-3">
                            <span class="flex size-9 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700">{{ mb_strtoupper(mb_substr($item['name'], 0, 1)) }}</span>
                            <span>
                                <span class="block text-sm font-semibold">{{ $item['name'] }}</span>
                                @if ($item['role'])
                                    <span class="block text-xs text-slate-500">{{ $item['role'] }}</span>
                                @endif
                            </span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif
