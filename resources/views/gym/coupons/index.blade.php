@php
    use App\Support\CouponOptions;

    $statusLabels = ['active' => 'Active', 'scheduled' => 'Scheduled', 'expired' => 'Expired', 'deactivated' => 'Deactivated'];
    $statusClasses = [
        'active' => 'bg-emerald-50 text-emerald-700',
        'deactivated' => 'bg-rose-50 text-rose-700',
        'scheduled' => 'bg-sky-50 text-sky-700',
        'expired' => 'bg-slate-100 text-slate-600',
    ];
    $appliesTo = fn ($coupon): string => $coupon->membershipPlan?->name
        ?? CouponOptions::fitnessServices()[$coupon->fitness_service] ?? 'All memberships';
    $validity = fn ($coupon): string => match (true) {
        $coupon->starts_on && $coupon->expires_on => $coupon->starts_on->format('d M Y').' – '.$coupon->expires_on->format('d M Y'),
        (bool) $coupon->starts_on => 'From '.$coupon->starts_on->format('d M Y'),
        (bool) $coupon->expires_on => 'Until '.$coupon->expires_on->format('d M Y'),
        default => 'No end date',
    };
@endphp

<x-layouts.admin title="My Coupons" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">My Coupons</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">My Coupons</h1>
            <p class="mt-1 text-sm text-slate-500">Discount and installment coupons for all your branches.</p>
        </div>
        <a href="{{ route('gym.coupons.create') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-500">
            <x-admin.icon name="plus" class="size-4" /> Create Coupon
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.coupons.index') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1 lg:max-w-sm">
                <label for="coupon-search" class="sr-only">Search coupons</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input id="coupon-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by coupon name or code" class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">All Status</option>
                <option value="active" @selected(($filters['status'] ?? null) === 'active')>Active</option>
                <option value="deactivated" @selected(($filters['status'] ?? null) === 'deactivated')>Deactivated</option>
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
        </form>

        <form id="bulk-form" method="POST" action="{{ route('gym.coupons.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
            @csrf
            <span class="mr-auto text-sm text-slate-500"><span data-selected-count>0</span> selected</span>
            <button type="submit" name="action" value="activate" data-requires-selection disabled class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">Activate</button>
            <button type="submit" name="action" value="deactivate" data-requires-selection data-confirm="Are you sure you want to deactivate the selected coupons? They can no longer be redeemed." disabled class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Deactivate</button>
        </form>

        @if ($coupons->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="credit-card" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No coupons yet</p>
                <p class="text-sm text-slate-500">Add a coupon to offer discounts or payment installments.</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3"><label class="sr-only" for="select-all">Select all</label><input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                            <th scope="col" class="px-4 py-3">Coupon Name</th>
                            <th scope="col" class="px-4 py-3">Coupon Code</th>
                            <th scope="col" class="px-4 py-3">Coupon Type</th>
                            <th scope="col" class="px-4 py-3 text-right">Discount</th>
                            <th scope="col" class="px-4 py-3">Applies To</th>
                            <th scope="col" class="px-4 py-3">Who Can Use</th>
                            <th scope="col" class="px-4 py-3">Validity</th>
                            <th scope="col" class="px-4 py-3">Limits</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($coupons as $coupon)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3"><label class="sr-only" for="select-{{ $coupon->id }}">Select {{ $coupon->code }}</label><input id="select-{{ $coupon->id }}" type="checkbox" name="ids[]" value="{{ $coupon->id }}" form="bulk-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600"></td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $coupon->name }}</td>
                                <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $coupon->code }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ CouponOptions::label('type', $coupon->type) }}
                                    @if ($coupon->installment_label)
                                        <p class="text-xs text-slate-500">{{ $coupon->installment_label }}@if ((float) $coupon->interest_rate > 0), {{ $coupon->interest_rate }}% p.a.@endif</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-slate-900 tabular-nums">
                                    {{ $coupon->discount_label ?? '—' }}
                                    @if ($coupon->max_discount !== null)
                                        <p class="text-xs font-normal text-slate-500">up to ₹{{ number_format($coupon->max_discount, 2) }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $appliesTo($coupon) }}
                                    <p class="text-xs text-slate-500">{{ $coupon->branch?->name ?? 'All branches' }}</p>
                                    @if ($coupon->member_code)
                                        <p class="text-xs text-slate-500">Member {{ $coupon->member_code }} only</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ CouponOptions::label('member_type', $coupon->member_type) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $validity($coupon) }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">
                                    <p>{{ $coupon->max_redemptions ?? 'Unlimited' }} total · {{ $coupon->max_redemptions_per_member ?? 'Unlimited' }} per customer</p>
                                    @if ($coupon->min_order !== null || $coupon->max_order !== null)
                                        <p class="text-slate-500">Order ₹{{ number_format($coupon->min_order ?? 0, 2) }} – {{ $coupon->max_order !== null ? '₹'.number_format($coupon->max_order, 2) : 'any' }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClasses[$coupon->status] }}">{{ $statusLabels[$coupon->status] }}</span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">@if ($coupon->branch_id === null && app(\App\Support\BranchContext::class)->loginBranch())<span class="text-xs text-slate-500">Shared by owner</span>@else<a href="{{ route('gym.coupons.edit', $coupon) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Edit</a>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 lg:hidden">
                @foreach ($coupons as $coupon)
                    <li class="flex flex-col gap-1 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 truncate font-mono font-semibold text-slate-900">{{ $coupon->code }}</p>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClasses[$coupon->status] }}">{{ $statusLabels[$coupon->status] }}</span>
                        </div>
                        <p class="text-sm text-slate-700">{{ $coupon->name }} · <a href="{{ route('gym.coupons.edit', $coupon) }}" class="font-medium text-indigo-600">Edit</a></p>
                        <p class="text-xs text-slate-500">
                            {{ $coupon->discount_label ?? CouponOptions::label('type', $coupon->type) }} · {{ $appliesTo($coupon) }} · {{ CouponOptions::label('member_type', $coupon->member_type) }} · {{ $validity($coupon) }}
                        </p>
                    </li>
                @endforeach
            </ul>

            @if ($coupons->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $coupons->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $coupons->total() }} {{ Str::plural('coupon', $coupons->total()) }}
        </div>
    </section>
</x-layouts.admin>
