@php($query = fn (array $changes): array => array_filter([...request()->only(['search', 'status', 'platform_plan_id', 'from', 'to']), ...$changes], fn ($value) => $value !== null && $value !== ''))
<x-layouts.admin title="Software Subscriptions">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><x-admin.icon name="chevron-right" class="size-3" /><span class="text-slate-700">Software Subscriptions</span></nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Software subscriptions</h1>
            <p class="mt-1 text-sm text-slate-500">Every plan sold to a gym. Renew or add one from the gym's page.</p>
        </div>
        <a href="{{ route('admin.platform-subscriptions.index', $query(['export' => 1])) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Export CSV</a>
    </x-slot:header>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.platform-subscriptions.index', $query(['status' => null])) }}" @class(['rounded-full border px-3 py-1 text-sm', 'border-indigo-600 bg-indigo-50 text-indigo-700' => empty($filters['status']), 'border-slate-300 bg-white text-slate-600' => ! empty($filters['status'])])>All</a>
        @foreach (\App\Models\PlatformSubscription::STATUSES as $key => $label)
            <a href="{{ route('admin.platform-subscriptions.index', $query(['status' => $key])) }}" @class(['rounded-full border px-3 py-1 text-sm', 'border-indigo-600 bg-indigo-50 text-indigo-700' => ($filters['status'] ?? null) === $key, 'border-slate-300 bg-white text-slate-600' => ($filters['status'] ?? null) !== $key])>{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
    </div>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
            @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            <x-form.input name="search" label="Gym" :value="$filters['search'] ?? null" placeholder="Gym name" />
            <x-form.select name="platform_plan_id" label="Plan" :options="$plans->all()" :value="$filters['platform_plan_id'] ?? null" placeholder="All plans" />
            <x-form.input name="from" label="Sold From" type="date" :value="$filters['from'] ?? null" />
            <x-form.input name="to" label="Sold To" type="date" :value="$filters['to'] ?? null" />
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
            <a href="{{ route('admin.platform-subscriptions.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
            <p class="ml-auto text-sm text-slate-600">Amount (not cancelled): <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($total, 2) }}</span></p>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-4 py-3">Gym</th><th class="px-4 py-3">Plan</th><th class="px-4 py-3">Period</th><th class="px-4 py-3 text-right">Amount</th><th class="px-4 py-3">Payment</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Sold</th><th class="px-4 py-3"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($subscriptions as $subscription)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('admin.gyms.show', $subscription->gym_id) }}" class="font-medium text-indigo-700 hover:underline">{{ $subscription->gym?->name }}</a></td>
                            <td class="px-4 py-3 text-slate-700">{{ $subscription->plan_name }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $subscription->starts_on->format('d M Y') }} – {{ $subscription->ends_on->format('d M Y') }}@if (in_array($subscription->status(), ['active', 'expiring'], true))<span class="block text-xs text-slate-500">{{ $subscription->daysLeft() }} {{ Str::plural('day', $subscription->daysLeft()) }} left</span>@endif</td>
                            <td class="px-4 py-3 text-right text-slate-700 tabular-nums">₹{{ number_format($subscription->amount, 2) }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ \App\Models\PlatformSubscription::PAYMENT_MODES[$subscription->payment_mode] ?? '—' }}<span class="block text-xs text-slate-500">{{ $subscription->reference }}</span></td>
                            <td class="px-4 py-3"><x-admin.status-badge :status="$subscription->status()">{{ \App\Models\PlatformSubscription::STATUSES[$subscription->status()] }}</x-admin.status-badge></td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $subscription->created_at?->format('d M Y') }}<span class="block text-xs text-slate-500">{{ $subscription->creator?->name }}</span></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('admin.gyms.show', $subscription->gym_id) }}" class="text-xs font-medium text-indigo-600">Renew</a>
                                @if ($subscription->cancelled_at === null)
                                    <form method="POST" action="{{ route('admin.platform-subscriptions.destroy', $subscription) }}" class="inline">@csrf @method('DELETE')<button data-confirm="Cancel this {{ $subscription->plan_name }} plan?" class="ml-2 text-xs font-medium text-rose-600">Cancel</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-6 py-16 text-center text-slate-500">No subscriptions match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    {{ $subscriptions->links() }}
</x-layouts.admin>
