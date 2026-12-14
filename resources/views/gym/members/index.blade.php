@php
    $filters = ['' => 'All', 'active' => 'Active', 'expiring' => 'Expiring', 'expired' => 'Expired'];
@endphp

<x-layouts.admin title="Members" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Members</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Members</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
        </div>
        <a href="{{ route('gym.members.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add member
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1">
                @foreach ($filters as $value => $label)
                    <a
                        href="{{ route('gym.members.index', array_filter(['status' => $value, 'search' => $search])) }}"
                        @class([
                            'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors',
                            'bg-white text-slate-900 shadow-sm' => $status === $value,
                            'text-slate-500 hover:text-slate-900' => $status !== $value,
                        ])
                    >{{ $label }}</a>
                @endforeach
            </div>

            <form action="{{ route('gym.members.index') }}" method="GET" class="relative sm:w-72">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <label for="member-search" class="sr-only">Filter members</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input
                    id="member-search"
                    type="search"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Filter by name or member ID"
                    class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
            </form>
        </div>

        @if ($members->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="users" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No members found</p>
                <p class="text-sm text-slate-500">Try a different search, filter or branch.</p>
            </div>
        @else
            {{-- Table (tablet and up) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Member</th>
                            <th scope="col" class="px-5 py-3">Branch</th>
                            <th scope="col" class="px-5 py-3">Plan</th>
                            <th scope="col" class="px-5 py-3">Joined</th>
                            <th scope="col" class="px-5 py-3">Expires</th>
                            <th scope="col" class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($members as $member)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-900">{{ $member['name'] }}</p>
                                    <x-admin.copy-code :code="$member['code']" class="mt-1" />
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $member['branch'] }}</td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $member['plan'] }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">{{ $member['joined_at']->format('M j, Y') }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">{{ $member['expires_at']->format('M j, Y') }}</td>
                                <td class="px-5 py-3.5"><x-admin.status-badge :status="$member['status']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile) --}}
            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($members as $member)
                    <li class="flex flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900">{{ $member['name'] }}</p>
                                <p class="text-xs text-slate-500">{{ $member['branch'] }}</p>
                                <x-admin.copy-code :code="$member['code']" class="mt-1" />
                            </div>
                            <x-admin.status-badge :status="$member['status']" />
                        </div>
                        <dl class="grid grid-cols-3 gap-2 text-xs">
                            <div><dt class="text-slate-400">Plan</dt><dd class="text-slate-700">{{ $member['plan'] }}</dd></div>
                            <div><dt class="text-slate-400">Joined</dt><dd class="text-slate-700">{{ $member['joined_at']->format('M j') }}</dd></div>
                            <div><dt class="text-slate-400">Expires</dt><dd class="text-slate-700">{{ $member['expires_at']->format('M j') }}</dd></div>
                        </dl>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            Showing {{ $members->count() }} {{ Str::plural('member', $members->count()) }}
        </div>
    </section>
</x-layouts.admin>
