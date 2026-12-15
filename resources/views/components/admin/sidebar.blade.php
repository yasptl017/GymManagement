@props(['panel'])

{{-- Mobile backdrop --}}
<div data-sidebar-close class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-sm sidebar-open:max-lg:block"></div>

<aside
    id="admin-sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-[width,translate] duration-200 ease-in-out sidebar-open:translate-x-0 lg:translate-x-0 lg:sidebar-collapsed:w-20"
    aria-label="Sidebar"
>
    {{-- Brand --}}
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 px-5 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0">
        <a href="{{ $panel['home'] }}" class="flex min-w-0 items-center gap-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white">
                <x-admin.icon name="dumbbell" class="size-5" stroke-width="2.25" />
            </span>
            <div class="min-w-0 lg:sidebar-collapsed:hidden">
                <p class="truncate text-sm font-semibold text-slate-900">{{ config('app.name') }}</p>
                <p class="truncate text-xs text-slate-500">{{ $panel['subtitle'] }}</p>
            </div>
        </a>
        <button type="button" data-sidebar-close class="ml-auto rounded-md p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Close sidebar">
            <x-admin.icon name="x" />
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 lg:sidebar-collapsed:overflow-visible">
        <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400 lg:sidebar-collapsed:hidden">Menu</p>

        <ul class="flex flex-col gap-1">
            @foreach ($panel['navigation'] as $item)
                @php
                    $hasChildren = isset($item['children']);
                    $isActive = $hasChildren
                        ? collect($item['children'])->flatMap(fn (array $child): array => $child['children'] ?? [$child])->contains('active', true)
                        : $item['active'];
                @endphp

                <li class="sidebar-item relative" @if ($hasChildren && $isActive) data-open @endif>
                    @if ($hasChildren)
                        <button
                            type="button"
                            data-submenu-trigger
                            aria-expanded="{{ $isActive ? 'true' : 'false' }}"
                            @class([
                                'group flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0',
                                'text-indigo-700' => $isActive,
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $isActive,
                            ])
                        >
                            <x-admin.icon :name="$item['icon']" @class(['text-indigo-600' => $isActive, 'text-slate-400 group-hover:text-slate-600' => ! $isActive]) />
                            <span class="flex-1 truncate text-left lg:sidebar-collapsed:hidden">{{ $item['label'] }}</span>
                            <x-admin.icon name="chevron-down" class="size-4 text-slate-400 transition-transform group-aria-expanded:rotate-180 lg:sidebar-collapsed:hidden" />
                        </button>

                        <div class="sidebar-submenu">
                            <div class="lg:sidebar-collapsed:w-52 lg:sidebar-collapsed:rounded-xl lg:sidebar-collapsed:border lg:sidebar-collapsed:border-slate-200 lg:sidebar-collapsed:bg-white lg:sidebar-collapsed:p-2 lg:sidebar-collapsed:shadow-lg">
                                <p class="hidden px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 lg:sidebar-collapsed:block">{{ $item['label'] }}</p>
                                <ul class="mt-1 ml-5 flex flex-col gap-0.5 border-l border-slate-200 pl-3 lg:sidebar-collapsed:m-0 lg:sidebar-collapsed:border-0 lg:sidebar-collapsed:p-0">
                                    @foreach ($item['children'] as $child)
                                        @if (isset($child['children']))
                                            @php($isGroupActive = collect($child['children'])->contains('active', true))
                                            <li class="sidebar-subgroup" @if ($isGroupActive) data-open @endif>
                                                <button
                                                    type="button"
                                                    data-submenu-trigger
                                                    aria-expanded="{{ $isGroupActive ? 'true' : 'false' }}"
                                                    @class([
                                                        'group flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-sm transition-colors',
                                                        'font-medium text-indigo-700' => $isGroupActive,
                                                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $isGroupActive,
                                                    ])
                                                >
                                                    <span class="flex-1 truncate">{{ $child['label'] }}</span>
                                                    <x-admin.icon name="chevron-down" class="size-3.5 text-slate-400 transition-transform group-aria-expanded:rotate-180" />
                                                </button>
                                                <ul class="sidebar-submenu mt-0.5 ml-3 flex-col gap-0.5 border-l border-slate-200 pl-3">
                                                    @foreach ($child['children'] as $link)
                                                        <li>
                                                            <a
                                                                href="{{ $link['url'] }}"
                                                                @if ($link['active']) aria-current="page" @endif
                                                                @class([
                                                                    'block truncate rounded-md px-3 py-1.5 text-sm transition-colors',
                                                                    'bg-indigo-50 font-medium text-indigo-700' => $link['active'],
                                                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $link['active'],
                                                                ])
                                                            >{{ $link['label'] }}</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </li>
                                            @continue
                                        @endif
                                        <li>
                                            <a
                                                href="{{ $child['url'] }}"
                                                @if ($child['active']) aria-current="page" @endif
                                                @class([
                                                    'block truncate rounded-md px-3 py-2 text-sm transition-colors',
                                                    'bg-indigo-50 font-medium text-indigo-700' => $child['active'],
                                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $child['active'],
                                                ])
                                            >{{ $child['label'] }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @else
                        <a
                            href="{{ $item['url'] }}"
                            @if ($isActive) aria-current="page" @endif
                            @class([
                                'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0',
                                'bg-indigo-50 text-indigo-700' => $isActive,
                                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $isActive,
                            ])
                        >
                            <x-admin.icon :name="$item['icon']" @class(['text-indigo-600' => $isActive, 'text-slate-400 group-hover:text-slate-600' => ! $isActive]) />
                            <span class="truncate lg:sidebar-collapsed:hidden">{{ $item['label'] }}</span>
                        </a>

                        <div class="sidebar-tooltip" role="tooltip">
                            <span class="mt-1.5 block whitespace-nowrap rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-medium text-white shadow-lg">{{ $item['label'] }}</span>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Collapse toggle (desktop) --}}
    <div class="hidden shrink-0 border-t border-slate-200 p-3 lg:block">
        <button
            type="button"
            data-sidebar-toggle
            class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 lg:sidebar-collapsed:justify-center lg:sidebar-collapsed:px-0"
        >
            <x-admin.icon name="collapse" class="size-5 transition-transform lg:sidebar-collapsed:rotate-180" />
            <span class="lg:sidebar-collapsed:hidden">Collapse sidebar</span>
            <span class="sr-only hidden lg:sidebar-collapsed:inline">Expand sidebar</span>
        </button>
    </div>
</aside>
