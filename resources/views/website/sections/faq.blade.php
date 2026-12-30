@if ($c['items'])
    <section id="faq" class="scroll-mt-20 bg-slate-50 py-16 sm:py-24">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-center text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ $c['heading'] }}</h2>
            <div class="mt-10 flex flex-col gap-3">
                @foreach ($c['items'] as $item)
                    <details class="group rounded-xl border border-slate-200 bg-white px-5 py-4 open:shadow-sm" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-left text-base font-semibold [&::-webkit-details-marker]:hidden">
                            {{ $item['question'] }}
                            <x-admin.icon name="chevron-down" class="size-5 shrink-0 text-slate-400 transition-transform group-open:rotate-180" />
                        </summary>
                        <p class="mt-3 text-sm leading-6 whitespace-pre-line text-slate-600">{{ $item['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endif
