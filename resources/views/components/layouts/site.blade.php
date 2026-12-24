@props(['title', 'site', 'dark' => false, 'contact' => null, 'timings' => null, 'nav' => false])

@php
    $branch = $site->branch;
    $mode = $dark ? ['mode' => 'dark'] : [];
    $initials = collect(preg_split('/\s+/', trim($branch->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => $dark])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $branch->name }} - {{ $title }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body @class([
        'min-h-screen font-sans antialiased',
        'bg-slate-950 text-slate-100' => $dark,
        'bg-slate-50 text-slate-900' => ! $dark,
    ])>
        <header @class(['border-b', 'border-slate-800 bg-slate-900' => $dark, 'border-slate-200 bg-white' => ! $dark])>
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3">
                <a href="{{ route('site.home', [$branch->publicCode(), ...$mode]) }}" class="flex min-w-0 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">{{ $initials }}</span>
                    <span class="truncate text-base font-semibold">{{ $branch->name }}</span>
                </a>
                @if ($contact)
                    <div class="flex shrink-0 items-center gap-2 text-sm">
                        @if ($contact['map_url'])
                            <a href="{{ $contact['map_url'] }}" target="_blank" rel="noopener" @class(['rounded-lg border px-3 py-1.5 font-medium', 'border-slate-700 hover:bg-slate-800' => $dark, 'border-slate-300 hover:bg-slate-100' => ! $dark])>Location</a>
                        @endif
                        @if ($contact['phone'])
                            <a href="tel:{{ $contact['phone'] }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 font-medium text-white hover:bg-indigo-500">Call</a>
                        @endif
                    </div>
                @endif
            </div>
            @if ($nav)
                <nav class="mx-auto flex max-w-5xl gap-1 overflow-x-auto px-4 pb-2 text-sm font-medium" aria-label="Pages">
                    @foreach (['site.home' => 'Home', 'site.packages' => 'Packages', 'site.trainers' => 'Trainers', 'site.about' => 'About'] as $routeName => $label)
                        <a href="{{ route($routeName, [$branch->publicCode(), ...$mode]) }}" @class([
                            'rounded-md px-3 py-1.5 whitespace-nowrap',
                            'bg-indigo-600 text-white' => request()->routeIs($routeName),
                            'text-slate-300 hover:bg-slate-800' => $dark && ! request()->routeIs($routeName),
                            'text-slate-600 hover:bg-slate-100' => ! $dark && ! request()->routeIs($routeName),
                        ])>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </header>

        <main class="mx-auto max-w-5xl px-4 py-6">
            @if (session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">{{ session('warning') }}</div>
            @endif

            {{ $slot }}
        </main>

        @if ($contact)
            <footer id="contact" @class(['mt-8 border-t', 'border-slate-800 bg-slate-900' => $dark, 'border-slate-200 bg-white' => ! $dark])>
                <div class="mx-auto grid max-w-5xl gap-6 px-4 py-8 text-sm sm:grid-cols-2 lg:grid-cols-5">
                    @if ($contact['phone'])
                        <div>
                            <p class="text-xs font-semibold tracking-wide uppercase opacity-60">Call Us</p>
                            <a href="tel:{{ $contact['phone'] }}" class="mt-1 block font-medium hover:underline">{{ $contact['phone'] }}</a>
                        </div>
                    @endif
                    @if ($contact['email'])
                        <div>
                            <p class="text-xs font-semibold tracking-wide uppercase opacity-60">Mail Us</p>
                            <a href="mailto:{{ $contact['email'] }}" class="mt-1 block font-medium break-all hover:underline">{{ $contact['email'] }}</a>
                        </div>
                    @endif
                    @if ($contact['area'] !== '')
                        <div>
                            <p class="text-xs font-semibold tracking-wide uppercase opacity-60">Location</p>
                            <p class="mt-1 font-medium">{{ $contact['area'] }}</p>
                        </div>
                    @endif
                    @if ($timings && $timings['opens'])
                        <div>
                            <p class="text-xs font-semibold tracking-wide uppercase opacity-60">Hours</p>
                            <p class="mt-1">Open Time: {{ $timings['opens'] }}</p>
                            <p>Close Time: {{ $timings['closes'] }}</p>
                        </div>
                    @endif
                    @if ($contact['whatsapp'])
                        <div>
                            <p class="text-xs font-semibold tracking-wide uppercase opacity-60">Connect With Us</p>
                            <a href="https://api.whatsapp.com/send?phone={{ $contact['whatsapp'] }}&text=Hi" target="_blank" rel="noopener" class="mt-1 inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 font-medium text-white hover:bg-emerald-500">WhatsApp</a>
                        </div>
                    @endif
                </div>
            </footer>
        @endif
    </body>
</html>
