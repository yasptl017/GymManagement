@php
    use App\Support\MembershipPlanOptions;

    $isDeactivatedView = ($filters['view'] ?? null) === 'deactivated';
@endphp

<x-layouts.admin title="My Membership Plans" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Membership Plans</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $isDeactivatedView ? 'Deactivated Plans' : 'Membership Plans' }}</h1>
            <p class="mt-1 text-sm text-slate-500">Plans you sell at all your branches, in the order they appear in the app.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('gym.membership-plans.import.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">Import</a>
            <a href="{{ route('gym.membership-plans.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
                <x-admin.icon name="document" class="size-4" /> Export CSV
            </a>
            <a href="{{ route('gym.membership-plans.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
                <x-admin.icon name="plus" class="size-4" /> Create Membership Plan
            </a>
        </div>
    </x-slot:header>

    <div class="flex flex-wrap items-center gap-2">
        @if ($isDeactivatedView)
            <a href="{{ route('gym.membership-plans.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">&larr; Back to active plans</a>
        @else
            <a href="{{ route('gym.membership-plans.index', ['view' => 'deactivated']) }}" class="text-sm font-medium text-slate-500 hover:text-slate-700">Deactivated Plans</a>
        @endif
    </div>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.membership-plans.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center">
            @if ($isDeactivatedView)
                <input type="hidden" name="view" value="deactivated">
            @endif
            <div class="relative flex-1 lg:max-w-sm">
                <label for="plan-search" class="sr-only">Search plans</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input id="plan-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by plan name or code" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <label for="category" class="sr-only">Category</label>
            <select id="category" name="category" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">Select Category</option>
                @foreach (MembershipPlanOptions::offered() as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
        </form>

        <form id="bulk-form" method="POST" action="{{ route('gym.membership-plans.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            @if ($isDeactivatedView)
                <button type="submit" name="action" value="activate" data-requires-selection data-confirm="Are you sure you want to activate the selected plans?" disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Activate</button>
            @else
                <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected plans? They can no longer be sold." disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Deactivate</button>
            @endif
            <button type="submit" name="action" value="delete" data-requires-selection data-confirm="Are you sure you want to delete the selected plans? Plans that have been sold are kept." disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                        <th scope="col" class="px-3 py-3">Plan Name</th>
                        <th scope="col" class="px-3 py-3">Plan Code</th>
                        <th scope="col" class="px-3 py-3">Fitness center</th>
                        <th scope="col" class="px-3 py-3">Services</th>
                        <th scope="col" class="px-3 py-3">Status</th>
                        <th scope="col" class="px-3 py-3">Tenure</th>
                        <th scope="col" class="px-3 py-3 text-right">Price</th>
                        <th scope="col" class="px-3 py-3 text-right">Discount Price</th>
                        <th scope="col" class="px-3 py-3">Created by</th>
                        <th scope="col" class="px-3 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @forelse ($plans as $plan)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><label class="sr-only" for="select-{{ $plan->id }}">Select {{ $plan->name }}</label><input id="select-{{ $plan->id }}" type="checkbox" name="ids[]" value="{{ $plan->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                            <td class="px-3 py-3">
                                <p class="font-medium text-slate-900">{{ $plan->name }}</p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if ($plan->is_free_trial)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Free Trial</span>
                                    @endif
                                    @if ($plan->session_count > 0)
                                        <span class="rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-700">{{ $plan->session_count }} {{ Str::plural('session', $plan->session_count) }}</span>
                                    @endif
                                    @if (! $plan->show_in_app)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Hidden in app</span>
                                    @endif
                                </div>
                                @if ($plan->trainers->isNotEmpty())
                                    <p class="mt-1 text-xs text-slate-500">{{ $plan->trainers->pluck('name')->implode(', ') }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3 font-mono text-xs whitespace-nowrap text-slate-600">{{ $plan->code }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $plan->branch?->name ?? 'All branches' }}</td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ implode(', ', $plan->category_labels) }}</td>
                            <td class="px-3 py-3"><x-admin.status-badge :status="$plan->deactivated_at ? 'closed' : 'active'">{{ $plan->deactivated_at ? 'Deactivated' : 'Active' }}</x-admin.status-badge></td>
                            <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $plan->tenure_label }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap text-slate-700 tabular-nums">₹{{ number_format($plan->price, 2) }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap text-slate-700 tabular-nums">{{ $plan->discounted_price !== null ? '₹'.number_format($plan->discounted_price, 2) : '—' }}</td>
                            <td class="px-3 py-3 text-xs text-slate-600">{{ $plan->creator?->name ?? '—' }}</td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">@if ($plan->branch_id === null && app(\App\Support\BranchContext::class)->loginBranch())<span class="text-xs text-slate-500">Shared by owner</span>@else<a href="{{ route('gym.membership-plans.edit', $plan) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">View/Edit</a>@endif</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-6 py-16 text-center">
                                <p class="text-sm font-medium text-slate-900">{{ $isDeactivatedView ? 'No deactivated plans' : 'No membership plans yet' }}</p>
                                @unless ($isDeactivatedView)
                                    <p class="mt-1 text-sm text-slate-500">Add your first plan so you can assign it to members.</p>
                                @endunless
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($plans->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">{{ $plans->links() }}</div>
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $plans->total() }} {{ Str::plural('plan', $plans->total()) }}
        </div>
    </section>
</x-layouts.admin>
