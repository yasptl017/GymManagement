@props(['panel'])

@php
    $admin = auth()->user();
    $initials = collect(explode(' ', $admin->name))->map(fn (string $part): string => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp

<header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
    <div class="flex h-16 items-center gap-3 px-4 sm:px-6">
        <button
            type="button"
            data-sidebar-toggle
            class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
            aria-controls="admin-sidebar"
            aria-label="Toggle sidebar"
        >
            <x-admin.icon name="menu" class="size-6" />
        </button>

        @if ($panel['branch_switcher'])
            <x-admin.branch-switcher />
        @endif

        {{-- Desktop search --}}
        <form action="{{ $panel['search']['action'] }}" method="GET" role="search" class="hidden flex-1 md:block md:max-w-md">
            <label for="global-search" class="sr-only">Search</label>
            <div class="relative">
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input
                    id="global-search"
                    data-global-search
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="{{ $panel['search']['placeholder'] }}"
                    class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pr-12 pl-9 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
                <kbd class="pointer-events-none absolute top-1/2 right-3 hidden -translate-y-1/2 rounded border border-slate-200 bg-white px-1.5 text-[10px] font-medium text-slate-400 lg:block">Ctrl K</kbd>
            </div>
        </form>

        <div class="ml-auto flex items-center gap-1 sm:gap-2">
            <button type="button" data-mobile-search-toggle class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 md:hidden" aria-label="Search">
                <x-admin.icon name="search" />
            </button>

            {{-- Notifications --}}
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Notifications">
                    <x-admin.icon name="bell" />
                    @if ($panel['unread'] > 0)
                        <span class="absolute top-1.5 right-1.5 size-2 rounded-full bg-rose-500 ring-2 ring-white"></span>
                    @endif
                </button>
                <div data-dropdown-menu class="absolute right-0 mt-2 hidden w-80 max-w-[calc(100vw-2rem)] origin-top-right rounded-xl border border-slate-200 bg-white shadow-lg">
                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <p class="text-sm font-semibold text-slate-900">Notifications</p>
                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">{{ $panel['unread'] }} new</span>
                    </div>
                    <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($panel['notifications'] as $notification)
                            <li>
                                <a href="{{ $notification['url'] ?? $panel['notifications_link']['url'] }}" class="block px-4 py-3 hover:bg-slate-50">
                                    <p class="text-sm text-slate-700"><span class="font-medium text-slate-900">{{ $notification['title'] }}</span> {{ $notification['body'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $notification['time'] }}</p>
                                </a>
                            </li>
                        @empty
                            <li class="px-4 py-6 text-center text-sm text-slate-500">You are all caught up.</li>
                        @endforelse
                    </ul>
                    <div class="flex border-t border-slate-100">
                        @isset($panel['mark_read'])
                            <form method="POST" action="{{ $panel['mark_read'] }}" class="flex-1 border-r border-slate-100">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Mark All as Read</button>
                            </form>
                        @endisset
                        <a href="{{ $panel['notifications_link']['url'] }}" class="flex-1 px-4 py-2.5 text-center text-sm font-medium text-indigo-600 hover:bg-slate-50">{{ $panel['notifications_link']['label'] }}</a>
                    </div>
                </div>
            </div>

            {{-- Profile --}}
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="flex items-center gap-2 rounded-lg p-1 pr-2 hover:bg-slate-100">
                    <span class="flex size-8 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700">{{ $initials }}</span>
                    <span class="hidden text-left sm:block">
                        <span class="block text-sm font-medium text-slate-900">{{ $admin->name }}</span>
                        <span class="block text-xs text-slate-500">{{ $admin->role->label() }}</span>
                    </span>
                    <x-admin.icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                </button>
                <div data-dropdown-menu class="absolute right-0 mt-2 hidden w-60 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                    <div class="border-b border-slate-100 px-3 py-2.5">
                        <p class="text-sm font-semibold text-slate-900">{{ $admin->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $admin->email }}</p>
                    </div>
                    @if ($panel['account_links'] !== [])
                        <div class="flex flex-col py-1">
                            @foreach ($panel['account_links'] as $link)
                                <a href="{{ $link['url'] }}" class="flex items-center gap-2.5 rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-slate-100">
                                    <x-admin.icon :name="$link['icon']" class="size-4 text-slate-400" /> {{ $link['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 pt-1">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-sm text-rose-600 hover:bg-rose-50">
                            <x-admin.icon name="logout" class="size-4" /> Sign out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile search --}}
    <div data-mobile-search class="hidden border-t border-slate-200 px-4 py-3 md:hidden">
        <form action="{{ $panel['search']['action'] }}" method="GET" role="search" class="relative">
            <label for="mobile-search" class="sr-only">Search</label>
            <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input
                id="mobile-search"
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="{{ $panel['search']['placeholder'] }}"
                class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
            >
        </form>
    </div>
</header>
