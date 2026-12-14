@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'amber' => 'bg-amber-50 text-amber-600',
    ];
@endphp

<x-layouts.admin title="Dashboard">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Overview of every gym and fitness center on the platform.</p>
        </div>
        <a href="{{ route('admin.gyms.index') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="building" class="size-4" /> View all gyms
        </a>
    </x-slot:header>

    {{-- Stats --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5">
                <span @class(['flex size-11 shrink-0 items-center justify-center rounded-lg', $tones[$stat['tone']]])>
                    <x-admin.icon :name="$stat['icon']" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm text-slate-500">{{ $stat['label'] }}</p>
                    <p class="text-2xl font-semibold text-slate-900 tabular-nums">{{ $stat['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Recent registrations --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Recent registrations</h2>
                <p class="text-sm text-slate-500">Latest gyms and fitness centers to join.</p>
            </div>
            <a href="{{ route('admin.gyms.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
        </div>

        <ul class="divide-y divide-slate-100">
            @foreach ($recentGyms as $gym)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-600">
                        {{ collect(explode(' ', $gym['name']))->map(fn (string $word): string => mb_substr($word, 0, 1))->take(2)->implode('') }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900">{{ $gym['name'] }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $gym['type'] }} · {{ $gym['city'] }} · {{ $gym['owner'] }}</p>
                    </div>
                    <span class="hidden text-sm text-slate-500 tabular-nums sm:block">{{ number_format($gym['members']) }} members</span>
                    <x-admin.status-badge :status="$gym['status']" />
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.admin>
