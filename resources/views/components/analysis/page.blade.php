@props(['title', 'hint' => null, 'branch' => null])

{{-- An analysis page: breadcrumb, title, branch scope, optional actions and filters, then the figures. --}}
<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span>Analysis</span>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $title }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
                <x-admin.branch-scope :branch="$branch" />
            </div>
            @if ($hint)
                <p class="mt-1 text-sm text-slate-500">{{ $hint }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </x-slot:header>

    @isset($filters)
        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
            {{ $filters }}
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-xs hover:bg-indigo-500">
                <x-admin.icon name="search" class="size-4" /> Show
            </button>
        </form>
    @endisset

    {{ $slot }}
</x-layouts.admin>
