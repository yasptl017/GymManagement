@php
    $statusTabs = ['' => 'All ('.$counts['all'].')', 'active' => 'Active ('.$counts['active'].')', 'suspended' => 'Suspended ('.$counts['suspended'].')'];
    $status = $filters['status'] ?? '';
    $query = fn (array $changes): array => array_filter([...request()->only(['search', 'status', 'plan', 'type']), ...$changes], fn ($value) => $value !== null && $value !== '');
@endphp

<x-layouts.admin title="Gyms">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Gyms</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">All gyms</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.gyms.index', $query(['export' => 1])) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Export CSV</a>
            <a href="{{ route('admin.gyms.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Register Gym</a>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4">
            <div class="flex gap-1 overflow-x-auto rounded-lg bg-slate-100 p-1 sm:w-fit">
                @foreach ($statusTabs as $value => $label)
                    <a href="{{ route('admin.gyms.index', $query(['status' => $value])) }}" @class([
                        'rounded-md px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors',
                        'bg-white text-slate-900 shadow-sm' => $status === $value,
                        'text-slate-500 hover:text-slate-900' => $status !== $value,
                    ])>{{ $label }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.gyms.index') }}" class="flex flex-wrap items-end gap-3">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <x-form.input name="search" label="Search" :value="$filters['search'] ?? null" placeholder="Gym, owner, email, branch or city" class="min-w-64 flex-1" />
                <x-form.select name="plan" label="Software Plan" :options="\App\Http\Controllers\Admin\GymController::PLAN_FILTERS" :value="$filters['plan'] ?? null" placeholder="Any" />
                <x-form.select name="type" label="Type" :options="\App\Http\Controllers\Admin\GymController::TYPES" :value="$filters['type'] ?? null" placeholder="All" />
                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
                <a href="{{ route('admin.gyms.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3">Gym</th>
                        <th scope="col" class="px-5 py-3">Owner</th>
                        <th scope="col" class="px-5 py-3">Branches</th>
                        <th scope="col" class="px-5 py-3 text-right">Live / All Members</th>
                        <th scope="col" class="px-5 py-3 text-right">Collected</th>
                        <th scope="col" class="px-5 py-3">Software Plan</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Registered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($gyms as $gym)
                        @php($row = $figures[$gym->id])
                        @php($plan = $gym->latestPlatformSubscription)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.gyms.show', $gym) }}" class="font-medium text-indigo-700 hover:underline">{{ $gym->name }}</a>
                                <p class="text-xs text-slate-500">{{ $gym->parentGym ? 'Private branch of '.$gym->parentGym->name : ($gym->phone ?: $gym->email) }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $gym->owner?->name }}<p class="text-xs text-slate-500">{{ $gym->owner?->email }}</p></td>
                            <td class="max-w-56 px-5 py-3.5 text-slate-600">{{ $gym->branches_count }}<p class="truncate text-xs text-slate-500">{{ $gym->branches->pluck('city')->filter()->unique()->implode(', ') }}</p></td>
                            <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums">{{ number_format($row['live_members']) }} / {{ number_format($row['members']) }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-700 tabular-nums">₹{{ number_format($row['collected'], 2) }}</td>
                            <td class="px-5 py-3.5">
                                @if ($plan)
                                    <x-admin.status-badge :status="$plan->status()">{{ $plan->plan_name }}</x-admin.status-badge>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $plan->status() === 'expired' ? 'Ended' : 'Ends' }} {{ $plan->ends_on->format('d M Y') }}</p>
                                @else
                                    <x-admin.status-badge status="none">No plan</x-admin.status-badge>
                                @endif
                            </td>
                            <td class="px-5 py-3.5"><x-admin.status-badge :status="$gym->status" /></td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-slate-600">{{ $gym->created_at?->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-16 text-center text-sm text-slate-500">No gyms match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $gyms->links() }}
</x-layouts.admin>
