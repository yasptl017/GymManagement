@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · {{ config('app.name') }} Admin</title>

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
        <x-admin.sidebar />

        <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-in-out lg:pl-64 lg:sidebar-collapsed:pl-20">
            <x-admin.topbar />

            <main class="flex-1 px-4 py-6 sm:px-6 lg:py-8">
                <div class="flex w-full flex-col gap-6">
                    @isset($header)
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                            {{ $header }}
                        </div>
                    @endisset

                    {{ $slot }}
                </div>
            </main>

            <footer class="border-t border-slate-200 px-4 py-4 text-xs text-slate-500 sm:px-6">
                &copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.
            </footer>
        </div>
    </body>
</html>
