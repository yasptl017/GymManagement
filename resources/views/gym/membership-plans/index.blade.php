<x-layouts.admin title="Membership Plans" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Membership Plans</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Membership Plans</h1>
            <p class="mt-1 text-sm text-slate-500">Plans you sell at all your branches, in the order they appear in the app.</p>
        </div>
        <a href="{{ route('gym.membership-plans.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Add Membership Plan
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        @if ($plans->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="credit-card" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No membership plans yet</p>
                <p class="text-sm text-slate-500">Add your first plan so you can assign it to members.</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3">#</th>
                            <th scope="col" class="px-4 py-3">Plan</th>
                            <th scope="col" class="px-4 py-3">Category</th>
                            <th scope="col" class="px-4 py-3">Tenure</th>
                            <th scope="col" class="px-4 py-3 text-right">Price</th>
                            <th scope="col" class="px-4 py-3 text-right">Total</th>
                            <th scope="col" class="px-4 py-3">Trainers</th>
                            <th scope="col" class="px-4 py-3">In App</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($plans as $plan)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 text-slate-500 tabular-nums">{{ $plan->app_sequence }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $plan->name }}</p>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @if ($plan->is_free_trial)
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Free Trial</span>
                                        @endif
                                        @if ($plan->is_one_time)
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">One Time</span>
                                        @endif
                                        @if ($plan->session_count > 0)
                                            <span class="rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-700">{{ $plan->session_count }} {{ Str::plural('session', $plan->session_count) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ implode(', ', $plan->category_labels) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">
                                    {{ $plan->tenure_label }}
                                    @if ($plan->freeze_days)
                                        <p class="text-xs text-slate-500">{{ $plan->freeze_days }} freeze {{ Str::plural('day', $plan->freeze_days) }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-slate-600 tabular-nums">
                                    @if ($plan->discounted_price !== null)
                                        <span class="text-slate-400 line-through">₹{{ number_format($plan->price, 2) }}</span>
                                    @else
                                        ₹{{ number_format($plan->price, 2) }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900 tabular-nums">₹{{ number_format($plan->total_price, 2) }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $plan->trainers->pluck('name')->implode(', ') ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs font-medium',
                                        'bg-emerald-50 text-emerald-700' => $plan->show_in_app,
                                        'bg-slate-100 text-slate-600' => ! $plan->show_in_app,
                                    ])>{{ $plan->show_in_app ? 'Shown' : 'Hidden' }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 lg:hidden">
                @foreach ($plans as $plan)
                    <li class="flex flex-col gap-1 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 truncate font-medium text-slate-900">{{ $plan->name }}</p>
                            <p class="shrink-0 font-semibold text-slate-900 tabular-nums">₹{{ number_format($plan->total_price, 2) }}</p>
                        </div>
                        <p class="text-xs text-slate-500">{{ $plan->tenure_label }} · {{ implode(', ', $plan->category_labels) }} · {{ $plan->show_in_app ? 'Shown in app' : 'Hidden in app' }}</p>
                    </li>
                @endforeach
            </ul>

            @if ($plans->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $plans->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $plans->total() }} {{ Str::plural('plan', $plans->total()) }}
        </div>
    </section>
</x-layouts.admin>
