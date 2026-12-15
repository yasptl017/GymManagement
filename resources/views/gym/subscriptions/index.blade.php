@php
    use App\Models\Subscription;
    use App\Support\SubscriptionFilter;

    $range = array_filter(['search' => $filter->get('search'), 'from' => $filter->get('from'), 'to' => $filter->get('to')]);
    $summaryLinks = [
        ['Total Subscriptions', $summary['total'], [], 'border-indigo-200 text-indigo-700 hover:bg-indigo-50'],
        ['Active Subscriptions', $summary['active'], ['status' => ['active']], 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'],
        ['Pending Subscriptions', $summary['pending'], ['status' => ['pending']], 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'],
        ['Expired Subscriptions', $summary['expired'], ['status' => ['expired']], 'border-rose-200 text-rose-700 hover:bg-rose-50'],
        ['Pending Payment', $summary['pending_payment'], ['payment_status' => ['pending']], 'border-amber-200 text-amber-700 hover:bg-amber-50'],
    ];
    $statusBadges = ['active' => 'active', 'pending' => 'pending', 'expired' => 'expired', 'used' => 'open'];
    $paymentBadges = ['paid' => 'active', 'pending' => 'pending', 'failed' => 'expired'];
    $money = fn ($amount): string => '₹'.number_format((float) $amount, 2);
    $checkboxClass = 'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700';
@endphp

<x-layouts.admin title="Subscriptions" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.membership-plans.index') }}" class="hover:text-slate-700">Memberships</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Subscriptions</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Subscriptions <span class="text-base font-normal text-slate-500">Listing</span></h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Membership plans invoiced between {{ $filter->rangeLabel() }}.</p>
        </div>
        <a href="{{ route('gym.subscriptions.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> Export to CSV
        </a>
    </x-slot:header>

    {{-- Search, date range and filters --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.subscriptions.index') }}" class="flex flex-col gap-3 p-4 lg:flex-row lg:items-end">
            @foreach (['gender', 'status', 'payment_status'] as $field)
                @foreach ($filter->selected($field) as $value)
                    <input type="hidden" name="{{ $field }}[]" value="{{ $value }}">
                @endforeach
            @endforeach
            @if ($filter->get('bounced'))
                <input type="hidden" name="bounced" value="1">
            @endif

            <div class="flex flex-1 flex-col gap-1.5">
                <label for="search" class="text-sm font-medium text-slate-700">Search</label>
                <input id="search" type="search" name="search" value="{{ $filter->get('search') }}" placeholder="Name, mobile, email, plan or invoice no." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <fieldset class="flex flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Invoice Date</legend>
                <div class="flex items-center gap-2">
                    <label for="from" class="sr-only">From</label>
                    <input id="from" type="date" name="from" value="{{ $filter->from()->toDateString() }}" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    <span class="text-xs text-slate-400">to</span>
                    <label for="to" class="sr-only">To</label>
                    <input id="to" type="date" name="to" value="{{ $filter->to()->toDateString() }}" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                </div>
                <x-form.error name="to" />
            </fieldset>
            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-700">Search</button>
                <button type="button" data-dialog-open="subscription-filters" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Subscriptions Filter
                    @if ($filter->activeFilterCount() > 0)
                        <span class="rounded-full bg-indigo-600 px-1.5 text-xs font-semibold text-white tabular-nums">{{ $filter->activeFilterCount() }}</span>
                    @endif
                </button>
            </div>
        </form>

        {{-- Summary --}}
        <div class="flex flex-wrap gap-2 border-t border-slate-200 px-4 py-3">
            @foreach ($summaryLinks as [$label, $count, $query, $classes])
                <a href="{{ route('gym.subscriptions.index', [...$range, ...$query]) }}" class="rounded-lg border bg-white px-3 py-1.5 text-sm font-medium {{ $classes }}">
                    {{ $label }} : <span class="tabular-nums">{{ number_format($count) }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Subscriptions --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        @if ($subscriptions->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="credit-card" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">No subscriptions between {{ $filter->rangeLabel() }}</p>
                <p class="text-sm text-slate-500">Subscriptions show up here once a membership plan is sold to a member.</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto xl:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-3 py-3">Invoice No.</th>
                            <th scope="col" class="px-3 py-3">Invoice Date</th>
                            <th scope="col" class="px-3 py-3">Customer Name</th>
                            <th scope="col" class="px-3 py-3">Plan Name</th>
                            <th scope="col" class="px-3 py-3">Start Date</th>
                            <th scope="col" class="px-3 py-3">End Date</th>
                            <th scope="col" class="px-3 py-3">Plan Status</th>
                            <th scope="col" class="px-3 py-3 text-right">Total Price</th>
                            <th scope="col" class="px-3 py-3 text-right">Paid Price</th>
                            <th scope="col" class="px-3 py-3 text-right">Balance Price</th>
                            <th scope="col" class="px-3 py-3">Payment Status</th>
                            <th scope="col" class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($subscriptions as $subscription)
                            @php($member = $subscription->member)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-3 font-medium whitespace-nowrap text-slate-700 tabular-nums">{{ $subscription->invoice_number }}</td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $subscription->invoice_date->format('d-m-y') }}</td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $member) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $member->customer_name }}</a>
                                    <p class="text-xs whitespace-nowrap text-slate-500">{{ $member->contact_number ?? 'Number not shared' }}</p>
                                    @if ($selectedBranch === null)
                                        <p class="text-xs text-slate-400">{{ $subscription->branch->name }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ $subscription->plan_name }}</td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $subscription->start_date->format('d-m-y') }}</td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-600">{{ $subscription->end_date->format('d-m-y') }}</td>
                                <td class="px-3 py-3">
                                    <x-admin.status-badge :status="$statusBadges[$subscription->status]">{{ Subscription::STATUSES[$subscription->status] }}</x-admin.status-badge>
                                    @if ($subscription->is_about_to_expire)
                                        <p class="mt-1 text-xs whitespace-nowrap text-amber-700">About to expire</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap text-slate-700 tabular-nums">{{ $money($subscription->total_price) }}</td>
                                <td class="px-3 py-3 text-right whitespace-nowrap text-slate-700 tabular-nums">{{ $money($subscription->paid_amount) }}</td>
                                <td @class(['px-3 py-3 text-right whitespace-nowrap tabular-nums', 'font-semibold text-rose-600' => (float) $subscription->balance > 0, 'text-slate-700' => (float) $subscription->balance <= 0])>{{ $money($subscription->balance) }}</td>
                                <td class="px-3 py-3">
                                    <x-admin.status-badge :status="$paymentBadges[$subscription->payment_status] ?? 'closed'">{{ Subscription::PAYMENT_STATUSES[$subscription->payment_status] ?? $subscription->payment_status }}</x-admin.status-badge>
                                    @if ($subscription->is_bounced)
                                        <p class="mt-1 text-xs text-rose-600">Bounced</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('gym.enquiries.follow-ups.index', $member) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-slate-700 hover:bg-slate-50">
                                            <x-admin.icon name="clock" class="size-3.5" /> Follow Up History
                                        </a>
                                        <a href="{{ route('gym.enquiries.edit', $member) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                            <x-admin.icon name="document" class="size-3.5" /> Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 xl:hidden">
                @foreach ($subscriptions as $subscription)
                    @php($member = $subscription->member)
                    <li class="flex flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('gym.enquiries.follow-ups.index', $member) }}" class="block truncate font-medium text-slate-900">{{ $member->customer_name }}</a>
                                <p class="text-xs text-slate-500">{{ $member->contact_number ?? 'Number not shared' }} · {{ $subscription->invoice_number }}</p>
                            </div>
                            <x-admin.status-badge :status="$statusBadges[$subscription->status]" class="shrink-0">{{ Subscription::STATUSES[$subscription->status] }}</x-admin.status-badge>
                        </div>
                        <p class="text-xs text-slate-600">{{ $subscription->plan_name }} · {{ $subscription->start_date->format('d-m-y') }} to {{ $subscription->end_date->format('d-m-y') }}</p>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                            <span>Total {{ $money($subscription->total_price) }}</span>
                            <span>Paid {{ $money($subscription->paid_amount) }}</span>
                            <span @class(['font-semibold text-rose-600' => (float) $subscription->balance > 0])>Balance {{ $money($subscription->balance) }}</span>
                            <x-admin.status-badge :status="$paymentBadges[$subscription->payment_status] ?? 'closed'">{{ Subscription::PAYMENT_STATUSES[$subscription->payment_status] ?? $subscription->payment_status }}</x-admin.status-badge>
                        </div>
                        <div class="flex gap-1.5">
                            <a href="{{ route('gym.enquiries.follow-ups.index', $member) }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Follow Up History</a>
                            <a href="{{ route('gym.enquiries.edit', $member) }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Edit</a>
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($subscriptions->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $subscriptions->links() }}
                </div>
            @endif
        @endif
    </section>

    {{-- Filters --}}
    <dialog id="subscription-filters" class="m-auto w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
        <form method="GET" action="{{ route('gym.subscriptions.index') }}">
            @foreach ($range as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach

            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Filters</h2>
                    <p class="text-sm text-slate-500">Select any of the following and click Apply.</p>
                </div>
                <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                    <x-admin.icon name="x" />
                </button>
            </div>

            <div class="flex max-h-[70vh] flex-col gap-5 overflow-y-auto p-5">
                @foreach ([
                    ['Gender', 'gender', ['male' => 'Total Males', 'female' => 'Total Females']],
                    ['Subscription Status', 'status', SubscriptionFilter::STATUSES],
                    ['Payment Status', 'payment_status', Subscription::PAYMENT_STATUSES],
                ] as [$legend, $field, $options])
                    <fieldset class="flex flex-col gap-2">
                        <legend class="mb-1 text-sm font-semibold text-slate-900">{{ $legend }}</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($options as $value => $label)
                                <label class="{{ $checkboxClass }}">
                                    <input type="checkbox" name="{{ $field }}[]" value="{{ $value }}" @checked(in_array($value, $filter->selected($field), true)) class="size-4 rounded accent-indigo-600">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-1 text-sm font-semibold text-slate-900">Bounced</legend>
                    <label class="{{ $checkboxClass }} w-fit">
                        <input type="checkbox" name="bounced" value="1" @checked($filter->get('bounced')) class="size-4 rounded accent-indigo-600">
                        Bounced Subscriptions
                    </label>
                </fieldset>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                @if ($filter->activeFilterCount() > 0)
                    <a href="{{ route('gym.subscriptions.index', $range) }}" class="mr-auto rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Clear filters</a>
                @endif
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Apply</button>
            </div>
        </form>
    </dialog>
</x-layouts.admin>
