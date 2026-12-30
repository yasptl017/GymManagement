@php
    $initials = collect(preg_split('/\s+/', trim($brand['name'])))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $logo = \App\Support\WebsiteContent::imageUrl($brand['logo']);
    $shareImage = \App\Support\WebsiteContent::imageUrl($seo['share_image']);
    $menu = collect([
        'features' => 'Features',
        'how-it-works' => 'How It Works',
        'pricing' => 'Pricing',
        'faq' => 'FAQ',
    ])->filter(fn ($label, $anchor) => $sections->contains(fn ($section) => (\App\Support\WebsiteContent::sections()[$section['key']]['anchor'] ?? null) === $anchor));
    $whatsapp = preg_replace('/\D+/', '', (string) $contact['whatsapp']);
    $socials = collect(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn'])->filter(fn ($label, $key) => filled($footer[$key]));
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $seo['title'] }}</title>
        @if ($seo['description'])
            <meta name="description" content="{{ $seo['description'] }}">
        @endif
        @if ($seo['keywords'])
            <meta name="keywords" content="{{ $seo['keywords'] }}">
        @endif
        <link rel="canonical" href="{{ route('website.home') }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:url" content="{{ route('website.home') }}">
        @if ($shareImage)
            <meta property="og:image" content="{{ $shareImage }}">
        @endif
        <meta name="theme-color" content="#4f46e5">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-slate-900 antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:shadow">Skip to content</a>

        @if ($brand['announcement'])
            <div class="bg-indigo-600 px-4 py-2 text-center text-xs font-medium text-white sm:text-sm">{{ $brand['announcement'] }}</div>
        @endif

        <header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <a href="#top" class="flex min-w-0 items-center gap-3">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="" class="size-10 shrink-0 rounded-xl object-contain">
                    @else
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-sm font-semibold text-white">{{ $initials }}</span>
                    @endif
                    <span class="min-w-0">
                        <span class="block truncate text-base font-semibold leading-tight">{{ $brand['name'] }}</span>
                        @if ($brand['tagline'])
                            <span class="block truncate text-xs text-slate-500">{{ $brand['tagline'] }}</span>
                        @endif
                    </span>
                </a>

                <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 lg:flex" aria-label="Main">
                    @foreach ($menu as $anchor => $label)
                        <a href="#{{ $anchor }}" class="hover:text-indigo-600">{{ $label }}</a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('home') }}" class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 sm:inline-flex">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 sm:inline-flex">{{ $brand['login_label'] }}</a>
                    @endauth
                    <a href="#demo" class="hidden rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 sm:inline-flex">{{ $brand['cta_label'] }}</a>
                    <button type="button" class="inline-flex size-10 items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100 lg:hidden" data-website-menu-toggle aria-expanded="false" aria-controls="website-menu">
                        <span class="sr-only">Open menu</span>
                        <x-admin.icon name="menu" class="size-6" />
                    </button>
                </div>
            </div>

            <div id="website-menu" class="border-t border-slate-200 bg-white px-4 pt-2 pb-4 lg:hidden" data-website-menu hidden>
                <nav class="flex flex-col text-sm font-medium text-slate-700" aria-label="Mobile">
                    @foreach ($menu as $anchor => $label)
                        <a href="#{{ $anchor }}" class="rounded-lg px-3 py-2.5 hover:bg-slate-100">{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @auth
                        <a href="{{ route('home') }}" class="rounded-lg border border-slate-300 px-3 py-2.5 text-center text-sm font-semibold text-slate-700">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 px-3 py-2.5 text-center text-sm font-semibold text-slate-700">{{ $brand['login_label'] }}</a>
                    @endauth
                    <a href="#demo" class="rounded-lg bg-indigo-600 px-3 py-2.5 text-center text-sm font-semibold text-white">{{ $brand['cta_label'] }}</a>
                </div>
            </div>
        </header>

        <main id="main">
            @foreach ($sections as $section)
                @include('website.sections.'.$section['key'], ['c' => $section['content']])
            @endforeach
        </main>

        <footer class="bg-slate-950 text-slate-400">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
                <div class="lg:col-span-2">
                    <div class="flex items-center gap-3">
                        @if ($logo)
                            <img src="{{ $logo }}" alt="" class="size-10 rounded-xl bg-white object-contain p-1">
                        @else
                            <span class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 text-sm font-semibold text-white">{{ $initials }}</span>
                        @endif
                        <span class="text-base font-semibold text-white">{{ $brand['name'] }}</span>
                    </div>
                    @if ($footer['about'])
                        <p class="mt-4 max-w-md text-sm leading-6">{{ $footer['about'] }}</p>
                    @endif
                    @if ($socials->isNotEmpty())
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($socials as $key => $label)
                                <a href="{{ $footer[$key] }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-800 px-3 py-1.5 text-xs font-medium text-slate-300 hover:border-slate-600 hover:text-white">{{ $label }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-white">Explore</h2>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($menu as $anchor => $label)
                            <li><a href="#{{ $anchor }}" class="hover:text-white">{{ $label }}</a></li>
                        @endforeach
                        <li><a href="#demo" class="hover:text-white">{{ $brand['cta_label'] }}</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-white">{{ $brand['login_label'] }}</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-white">Contact</h2>
                    <ul class="mt-4 space-y-2 text-sm">
                        @if ($contact['phone'])
                            <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}" class="hover:text-white">{{ $contact['phone'] }}</a></li>
                        @endif
                        @if ($contact['email'])
                            <li><a href="mailto:{{ $contact['email'] }}" class="break-all hover:text-white">{{ $contact['email'] }}</a></li>
                        @endif
                        @if ($contact['address'])
                            <li class="whitespace-pre-line">{{ $contact['address'] }}</li>
                        @endif
                        @if ($contact['hours'])
                            <li>{{ $contact['hours'] }}</li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="border-t border-slate-800">
                <p class="mx-auto max-w-7xl px-4 py-5 text-xs sm:px-6 lg:px-8">&copy; {{ now()->year }} {{ $brand['name'] }}. {{ $footer['copyright'] }}</p>
            </div>
        </footer>

        @if ($whatsapp)
            <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="fixed right-4 bottom-4 z-40 inline-flex items-center gap-2 rounded-full bg-emerald-500 px-4 py-3 text-sm font-semibold text-white shadow-lg hover:bg-emerald-400">
                <x-admin.icon name="chat" class="size-5" />
                <span class="hidden sm:inline">Chat on WhatsApp</span>
                <span class="sr-only sm:hidden">Chat on WhatsApp</span>
            </a>
        @endif
    </body>
</html>
