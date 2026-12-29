@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'amber' => 'bg-amber-50 text-amber-600',
    ];
    $chart = fn (string $key): array => array_map(fn (array $month): array => ['label' => $month['label'], 'title' => $month['title'], 'value' => (int) round($month[$key])], $monthly);
@endphp

<x-layouts.admin title="Dashboard">
    <x-slot:header>
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Every gym, branch, member and software plan on the platform.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.statistics.index') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="chart" class="size-4" /> Statistics
            </a>
            <a href="{{ route('admin.gyms.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
                <x-admin.icon name="building" class="size-4" /> Register Gym
            </a>
        </div>
    </x-slot:header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $stat)
            <a href="{{ $stat['url'] }}" class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 transition-colors hover:border-indigo-200">
                <span @class(['flex size-11 shrink-0 items-center justify-center rounded-lg', $tones[$stat['tone']]])>
                    <x-admin.icon :name="$stat['icon']" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm text-slate-500">{{ $stat['label'] }}</p>
                    <p class="text-2xl font-semibold text-slate-900 tabular-nums">{{ $stat['value'] }}</p>
                    <p class="truncate text-xs text-slate-500">{{ $stat['note'] }}</p>
                </div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Memberships sold by all gyms</h2>
                <p class="text-sm text-slate-500">Last 6 months.</p>
            </div>
            <x-admin.column-chart :columns="$chart('memberships')" unit="memberships" class="p-5" />
        </section>
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">Software revenue (₹)</h2>
                <p class="text-sm text-slate-500">Plans sold to gyms, last 6 months.</p>
            </div>
            <x-admin.column-chart :columns="$chart('platform')" unit="rupees" class="p-5" />
        </section>
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Recent registrations</h2>
                    <p class="text-sm text-slate-500">Latest gyms to join.</p>
                </div>
                <a href="{{ route('admin.gyms.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($recentGyms as $gym)
                    @php($plan = $gym->latestPlatformSubscription)
                    <li>
                        <a href="{{ route('admin.gyms.show', $gym) }}" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 hover:bg-slate-50">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-600">
                                {{ collect(explode(' ', $gym->name))->map(fn (string $word): string => mb_substr($word, 0, 1))->take(2)->implode('') }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $gym->name }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $gym->owner?->name }} · {{ $gym->branches_count }} {{ Str::plural('branch', $gym->branches_count) }} · {{ $plan ? $plan->plan_name.' plan' : 'No plan' }}</p>
                            </div>
                            <span class="hidden text-sm text-slate-500 tabular-nums sm:block">{{ number_format($recentFigures[$gym->id]['live_members']) }} live members</span>
                            <x-admin.status-badge :status="$gym->status" />
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">No gyms yet. <a href="{{ route('admin.gyms.create') }}" class="font-medium text-indigo-600">Register the first one.</a></li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Plans expiring soon</h2>
                    <p class="text-sm text-slate-500">Within {{ \App\Models\PlatformSubscription::EXPIRING_DAYS }} days.</p>
                </div>
                <a href="{{ route('admin.platform-subscriptions.index', ['status' => 'expiring']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($expiring as $subscription)
                    <li>
                        <a href="{{ route('admin.gyms.show', $subscription->gym_id) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-slate-50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-slate-900">{{ $subscription->gym?->name }}</span>
                                <span class="block text-xs text-slate-500">{{ $subscription->plan_name }} · ends {{ $subscription->ends_on->format('d M Y') }}</span>
                            </span>
                            <span class="shrink-0 text-xs font-medium text-amber-700">{{ $subscription->daysLeft() }} {{ Str::plural('day', $subscription->daysLeft()) }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-500">No plan ends in the next {{ \App\Models\PlatformSubscription::EXPIRING_DAYS }} days.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.admin>
