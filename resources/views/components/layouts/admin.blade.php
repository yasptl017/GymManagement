@props(['title' => 'Dashboard', 'panel' => \App\Support\AdminPanel::SuperAdmin])

@php
    $panelConfig = \App\Support\AdminPanel::config($panel);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · {{ config('app.name') }} {{ $panelConfig['subtitle'] }}</title>

        {{-- Restore the sidebar state before paint to avoid a layout flash. --}}
        <script>
            if (localStorage.getItem('admin.sidebar') === 'collapsed') {
                document.documentElement.dataset.sidebar = 'collapsed';
            }
        </script>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <x-admin.sidebar :panel="$panelConfig" />

        <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-in-out lg:pl-80 lg:sidebar-collapsed:pl-20">
            <x-admin.topbar :panel="$panelConfig" />

            <main class="flex-1 px-4 py-6 sm:px-6 lg:py-8">
                <div class="flex w-full flex-col gap-6">
                    @if (session()->has(\App\Http\Controllers\ImpersonationController::SESSION_KEY))
                        <form method="POST" action="{{ route('impersonation.destroy') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            @csrf
                            @method('DELETE')
                            <span>Super admin view: you are signed in as <span class="font-semibold">{{ auth()->user()->name }}</span>. Changes are saved as this user.</span>
                            <button class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-500">Return to Super Admin</button>
                        </form>
                    @endif
                    @isset($header)
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            {{ $header }}
                        </div>
                    @endisset

                    @if (session('status'))
                        <div class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">
                            <x-admin.icon name="shield" class="size-4" /> {{ session('status') }}
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>

            <footer class="border-t border-slate-200 px-4 py-4 text-xs text-slate-500 sm:px-6">
                &copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.
            </footer>
        </div>
    </body>
</html>
