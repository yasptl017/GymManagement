@php($image = \App\Support\WebsiteContent::imageUrl($c['image']))
<section id="top" class="relative overflow-hidden bg-slate-950 text-white">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div class="absolute -top-40 left-1/2 h-[36rem] w-[60rem] -translate-x-1/2 rounded-full bg-indigo-600/30 blur-3xl"></div>
        <div class="absolute right-0 bottom-0 h-72 w-72 rounded-full bg-violet-600/20 blur-3xl"></div>
    </div>
    <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-2 lg:px-8 lg:py-28">
        <div>
            @if ($c['badge'])
                <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-indigo-200">
                    <span class="size-1.5 rounded-full bg-emerald-400"></span>{{ $c['badge'] }}
                </p>
            @endif
            <h1 class="mt-5 text-4xl font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">
                {{ $c['title'] }}
                @if ($c['highlight'])
                    <span class="bg-gradient-to-r from-indigo-300 via-violet-300 to-fuchsia-300 bg-clip-text text-transparent">{{ $c['highlight'] }}</span>
                @endif
            </h1>
            @if ($c['subtitle'])
                <p class="mt-6 max-w-xl text-base leading-7 text-slate-300 sm:text-lg">{{ $c['subtitle'] }}</p>
            @endif
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="#demo" class="inline-flex items-center justify-center rounded-lg bg-indigo-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-500/30 hover:bg-indigo-400">{{ $c['primary_label'] }}</a>
                @if ($c['secondary_label'])
                    <a href="#features" class="inline-flex items-center justify-center rounded-lg border border-white/20 px-6 py-3 text-sm font-semibold text-white hover:bg-white/10">{{ $c['secondary_label'] }}</a>
                @endif
            </div>
            @if ($c['points'])
                <ul class="mt-8 flex flex-col gap-2 text-sm text-slate-300 sm:flex-row sm:flex-wrap sm:gap-x-6">
                    @foreach ($c['points'] as $point)
                        <li class="flex items-center gap-2">
                            <svg class="size-4 shrink-0 text-emerald-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="relative">
            @if ($image)
                <img src="{{ $image }}" alt="{{ $c['highlight'] ?: $c['title'] }}" class="w-full rounded-2xl border border-white/10 shadow-2xl shadow-indigo-950/50">
            @else
                {{-- Built-in preview of the dashboard, drawn with markup so no screenshot is needed. --}}
                <div class="rounded-2xl border border-white/10 bg-slate-900/80 p-2 shadow-2xl shadow-indigo-950/60 ring-1 ring-white/5" aria-hidden="true">
                    <div class="flex items-center gap-1.5 px-2 py-1.5">
                        <span class="size-2.5 rounded-full bg-rose-400/80"></span><span class="size-2.5 rounded-full bg-amber-400/80"></span><span class="size-2.5 rounded-full bg-emerald-400/80"></span>
                        <span class="ml-3 h-5 flex-1 rounded-md bg-white/5"></span>
                    </div>
                    <div class="flex gap-2 rounded-xl bg-slate-50 p-2 text-slate-900 sm:gap-3 sm:p-3">
                        <div class="hidden w-28 shrink-0 flex-col gap-1.5 rounded-lg bg-white p-2 sm:flex">
                            <span class="mb-1 h-5 w-16 rounded bg-indigo-600"></span>
                            @foreach (['Dashboard', 'Enquiries', 'Members', 'Billing', 'Attendance', 'Reports'] as $item)
                                <span @class(['rounded px-2 py-1 text-[10px] font-medium', 'bg-indigo-50 text-indigo-700' => $loop->first, 'text-slate-500' => ! $loop->first])>{{ $item }}</span>
                            @endforeach
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-2 sm:gap-3">
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ([['Active Members', '1,248', 'text-indigo-600'], ['Today\'s Collection', '₹42,500', 'text-emerald-600'], ['Renewals Due', '36', 'text-amber-600'], ['New Enquiries', '18', 'text-violet-600']] as [$label, $value, $color])
                                    <div class="rounded-lg bg-white p-2">
                                        <p class="truncate text-[9px] text-slate-500 sm:text-[10px]">{{ $label }}</p>
                                        <p class="mt-0.5 text-sm font-semibold {{ $color }}">{{ $value }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <div class="rounded-lg bg-white p-3">
                                <p class="text-[10px] font-semibold text-slate-700">Monthly Collection</p>
                                <div class="mt-2 flex h-24 items-end gap-1.5 sm:h-28">
                                    @foreach ([40, 55, 48, 62, 58, 70, 66, 78, 74, 86, 82, 95] as $height)
                                        <span class="flex-1 rounded-t bg-gradient-to-t from-indigo-600 to-violet-400" style="height: {{ $height }}%"></span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="rounded-lg bg-white p-2">
                                @foreach ([['Rahul S.', '3 Months', 'Paid', 'bg-emerald-100 text-emerald-700'], ['Priya P.', '1 Year', 'Renewal', 'bg-amber-100 text-amber-700'], ['Amit K.', '1 Month', 'Paid', 'bg-emerald-100 text-emerald-700']] as [$name, $plan, $status, $badge])
                                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-1.5 text-[10px] last:border-0">
                                        <span class="flex items-center gap-1.5 font-medium text-slate-700"><span class="size-4 rounded-full bg-slate-200"></span>{{ $name }}</span>
                                        <span class="text-slate-500">{{ $plan }}</span>
                                        <span class="rounded-full px-1.5 py-0.5 font-medium {{ $badge }}">{{ $status }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute -bottom-5 -left-3 hidden items-center gap-3 rounded-xl bg-white p-3 text-slate-900 shadow-xl sm:flex" aria-hidden="true">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600"><x-admin.icon name="chat" class="size-5" /></span>
                    <span><span class="block text-xs font-semibold">Renewal reminder sent</span><span class="block text-[11px] text-slate-500">on WhatsApp, 2 min ago</span></span>
                </div>
            @endif
        </div>
    </div>
</section>
