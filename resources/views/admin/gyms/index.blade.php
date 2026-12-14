@php
    $filters = ['' => 'All', 'active' => 'Active', 'pending' => 'Pending', 'suspended' => 'Suspended'];
@endphp

<x-layouts.admin title="Gyms & Fitness Centers">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Gyms & Centers</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Registered gyms & fitness centers</h1>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1">
                @foreach ($filters as $value => $label)
                    <a
                        href="{{ route('admin.gyms.index', array_filter(['status' => $value, 'search' => $search])) }}"
                        @class([
                            'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors',
                            'bg-white text-slate-900 shadow-sm' => $status === $value,
                            'text-slate-500 hover:text-slate-900' => $status !== $value,
                        ])
                    >{{ $label }}</a>
                @endforeach
            </div>

            <form action="{{ route('admin.gyms.index') }}" method="GET" class="relative sm:w-72">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <label for="gym-search" class="sr-only">Filter gyms</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input
                    id="gym-search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Filter by name, owner, city"
                    class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
            </form>
        </div>

        @if ($gyms->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="building" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No gyms found</p>
                <p class="text-sm text-slate-500">Try a different search term or filter.</p>
            </div>
        @else
            {{-- Table (tablet and up) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Name</th>
                            <th scope="col" class="px-5 py-3">Owner</th>
                            <th scope="col" class="px-5 py-3">City</th>
                            <th scope="col" class="px-5 py-3 text-right">Members</th>
                            <th scope="col" class="px-5 py-3">Plan</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                            <th scope="col" class="px-5 py-3">Registered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($gyms as $gym)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $gym['name'] }}</p>
                                    <p class="text-xs text-slate-500">{{ $gym['type'] }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $gym['owner'] }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $gym['city'] }}</td>
                                <td class="px-5 py-3.5 text-right text-slate-600 tabular-nums">{{ number_format($gym['members']) }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $gym['plan'] }}</td>
                                <td class="px-5 py-3.5"><x-admin.status-badge :status="$gym['status']" /></td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">{{ \Illuminate\Support\Carbon::parse($gym['registered_at'])->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile) --}}
            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($gyms as $gym)
                    <li class="flex flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900">{{ $gym['name'] }}</p>
                                <p class="text-xs text-slate-500">{{ $gym['type'] }} · {{ $gym['city'] }}</p>
                            </div>
                            <x-admin.status-badge :status="$gym['status']" />
                        </div>
                        <dl class="grid grid-cols-3 gap-2 text-xs">
                            <div><dt class="text-slate-400">Owner</dt><dd class="truncate text-slate-700">{{ $gym['owner'] }}</dd></div>
                            <div><dt class="text-slate-400">Members</dt><dd class="text-slate-700 tabular-nums">{{ number_format($gym['members']) }}</dd></div>
                            <div><dt class="text-slate-400">Plan</dt><dd class="text-slate-700">{{ $gym['plan'] }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            Showing {{ $gyms->count() }} {{ Str::plural('result', $gyms->count()) }}
        </div>
    </section>
</x-layouts.admin>
