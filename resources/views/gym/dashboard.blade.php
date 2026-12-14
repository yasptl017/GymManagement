@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'amber' => 'bg-amber-50 text-amber-600',
    ];
@endphp

<x-layouts.admin title="Dashboard" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $gym->name }}</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Here's what's happening at your gym today.</p>
        </div>
        <a href="{{ route('gym.members.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add member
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
                    <p class="text-xs text-slate-400">{{ $stat['hint'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Recent members --}}
        <section class="rounded-xl border border-slate-200 bg-white xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Recent members</h2>
                    <p class="text-sm text-slate-500">Latest people to join.</p>
                </div>
                <a href="{{ route('gym.members.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($recentMembers as $member)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-600">
                            {{ collect(explode(' ', $member['name']))->map(fn (string $word): string => mb_substr($word, 0, 1))->implode('') }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-slate-900">{{ $member['name'] }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $member['code'] }} · {{ $member['plan'] }} · {{ $member['branch'] }}</p>
                        </div>
                        <span class="hidden text-xs text-slate-500 sm:block">Joined {{ $member['joined_at']->format('M j') }}</span>
                        <x-admin.status-badge :status="$member['status']" />
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">No members yet.</li>
                @endforelse
            </ul>
        </section>

        {{-- Today's classes --}}
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Today's classes</h2>
                <p class="text-sm text-slate-500">{{ now()->format('l, M j') }}</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($classes as $class)
                    <li class="flex items-center gap-4 px-5 py-3.5">
                        <span class="w-12 shrink-0 text-sm font-semibold text-slate-900 tabular-nums">{{ $class['time'] }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-slate-900">{{ $class['name'] }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $class['trainer'] }} · {{ $class['branch'] }}</p>
                        </div>
                        <span class="text-xs text-slate-500 tabular-nums">{{ $class['booked'] }}/{{ $class['capacity'] }}</span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">No classes scheduled.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Branch overview (only when viewing more than one branch) --}}
    @if ($branchSummaries->count() > 1)
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Branch overview</h2>
                <p class="text-sm text-slate-500">Use the branch switcher at the top to focus on one location.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Branch</th>
                            <th scope="col" class="px-5 py-3 text-right">Members</th>
                            <th scope="col" class="px-5 py-3 text-right">Check-ins today</th>
                            <th scope="col" class="px-5 py-3 text-right">Revenue (month)</th>
                            <th scope="col" class="px-5 py-3 text-right">Trainers</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($branchSummaries as $summary)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $summary['branch']->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $summary['branch']->city }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-right text-slate-600 tabular-nums">{{ number_format($summary['members']) }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-600 tabular-nums">{{ number_format($summary['check_ins']) }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-600 tabular-nums">₹{{ number_format($summary['revenue']) }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-600 tabular-nums">{{ $summary['trainers'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-layouts.admin>
