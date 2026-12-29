@php
    $current = $gym->currentPlatformSubscription;
    $card = 'rounded-xl border border-slate-200 bg-white';
    $figures = [
        ['Branches', number_format($allTime['branches']).($current?->max_branches ? ' / '.$current->max_branches : '')],
        ['Live Members', number_format($allTime['live_members']).($current?->max_members ? ' / '.number_format($current->max_members) : '')],
        ['All Members', number_format($allTime['members'])],
        ['Collected This Month', '₹'.number_format($thisMonth['collected'], 2)],
        ['Collected All Time', '₹'.number_format($allTime['collected'], 2)],
        ['Balance Due', '₹'.number_format($balanceDue, 2)],
        ['Enquiries This Month', number_format($thisMonth['enquiries'])],
        ['Check-ins This Month', number_format($thisMonth['check_ins'])],
    ];
@endphp

<x-layouts.admin :title="$gym->name">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('admin.gyms.index') }}" class="hover:text-slate-700">Gyms</a>
            </nav>
            <h1 class="flex flex-wrap items-center gap-3 text-2xl font-semibold tracking-tight text-slate-900">{{ $gym->name }} <x-admin.status-badge :status="$gym->status" /></h1>
            <p class="mt-1 text-sm text-slate-500">
                @if ($gym->parentGym)
                    Private branch of <a href="{{ route('admin.gyms.show', $gym->parentGym) }}" class="font-medium text-indigo-600">{{ $gym->parentGym->name }}</a> ·
                @endif
                Registered {{ $gym->created_at?->format('d M Y') }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @unless ($gym->isSuspended())
                <form method="POST" action="{{ route('admin.gyms.impersonate', $gym) }}">
                    @csrf
                    <button data-confirm="Open {{ $gym->name }} signed in as {{ $gym->owner?->name }}? Anything you change is saved as the owner." class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Open as Owner</button>
                </form>
            @endunless
            <a href="{{ route('admin.gyms.edit', $gym) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Edit Gym</a>
        </div>
    </x-slot:header>

    @if ($gym->isSuspended())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            Suspended {{ $gym->suspended_at?->format('d M Y, h:i A') }}: {{ $gym->suspension_reason }}. The owner and staff cannot sign in.
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ($figures as [$label, $value])
            <div class="{{ $card }} p-4">
                <p class="text-xs text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-xl font-semibold text-slate-900 tabular-nums">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="flex flex-col gap-6 xl:col-span-2">
            <section class="{{ $card }}">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Branches</h2>
                    <a href="{{ route('admin.branches.index', ['gym_id' => $gym->id]) }}" class="text-sm font-medium text-indigo-600">Manage</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-5 py-2.5">Branch</th><th class="px-5 py-2.5">City</th><th class="px-5 py-2.5 text-right">Members</th><th class="px-5 py-2.5">Own Login</th><th class="px-5 py-2.5">Status</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($branches as $branch)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-slate-900">{{ $branch->name }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $branch->city ?: '—' }}</td>
                                    <td class="px-5 py-3 text-right text-slate-700 tabular-nums">{{ number_format($membersPerBranch[$branch->id] ?? 0) }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $branch->loginUser?->email ?? '—' }}@if ($branch->login_on_switch)<span class="block text-xs text-slate-500">login on switch</span>@endif</td>
                                    <td class="px-5 py-3"><x-admin.status-badge :status="$branch->is_active ? 'active' : 'closed'">{{ $branch->is_active ? 'Open' : 'Closed' }}</x-admin.status-badge></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No branches.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($gym->privateBranchGyms->isNotEmpty())
                    <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-600">
                        Private branches:
                        @foreach ($gym->privateBranchGyms as $child)
                            <a href="{{ route('admin.gyms.show', $child) }}" class="font-medium text-indigo-600">{{ $child->name }}</a>@unless ($loop->last), @endunless
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="{{ $card }}">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Software Plan History</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500 uppercase"><tr><th class="px-5 py-2.5">Plan</th><th class="px-5 py-2.5">Period</th><th class="px-5 py-2.5 text-right">Amount</th><th class="px-5 py-2.5">Payment</th><th class="px-5 py-2.5">Status</th><th class="px-5 py-2.5"></th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($gym->platformSubscriptions as $subscription)
                                <tr>
                                    <td class="px-5 py-3"><p class="font-medium text-slate-900">{{ $subscription->plan_name }}</p><p class="text-xs text-slate-500">{{ $subscription->max_branches ?? 'Unlimited' }} branches · {{ $subscription->max_members ? number_format($subscription->max_members) : 'Unlimited' }} members</p></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-slate-600">{{ $subscription->starts_on->format('d M Y') }} – {{ $subscription->ends_on->format('d M Y') }}</td>
                                    <td class="px-5 py-3 text-right text-slate-700 tabular-nums">₹{{ number_format($subscription->amount, 2) }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ \App\Models\PlatformSubscription::PAYMENT_MODES[$subscription->payment_mode] ?? '—' }}@if ($subscription->reference)<span class="block text-xs text-slate-500">{{ $subscription->reference }}</span>@endif<span class="block text-xs text-slate-500">by {{ $subscription->creator?->name ?? '—' }}</span></td>
                                    <td class="px-5 py-3"><x-admin.status-badge :status="$subscription->status()">{{ \App\Models\PlatformSubscription::STATUSES[$subscription->status()] }}</x-admin.status-badge></td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($subscription->cancelled_at === null)
                                            <form method="POST" action="{{ route('admin.platform-subscriptions.destroy', $subscription) }}">@csrf @method('DELETE')<button data-confirm="Cancel the {{ $subscription->plan_name }} plan of {{ $gym->name }}?" class="text-xs font-medium text-rose-600 hover:underline">Cancel</button></form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No software plan sold yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="{{ $card }}">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">Logins ({{ $people->count() + 1 }})</h2>
                    <a href="{{ route('admin.users.index', ['gym_id' => $gym->id]) }}" class="text-sm font-medium text-indigo-600">Manage</a>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    <li class="flex justify-between gap-3 px-5 py-2.5"><span class="font-medium text-slate-900">{{ $gym->owner?->name }} <span class="text-slate-500">· {{ $gym->owner?->email }}</span></span><span class="text-xs text-slate-500">Owner</span></li>
                    @foreach ($people as $person)
                        <li class="flex justify-between gap-3 px-5 py-2.5"><span class="text-slate-800">{{ $person->name }} <span class="text-slate-500">· {{ $person->email }}</span></span><span class="text-xs text-slate-500">{{ $person->role->label() }}</span></li>
                    @endforeach
                </ul>
            </section>
        </div>

        <div class="flex flex-col gap-6">
            <section class="{{ $card }} p-5">
                <h2 class="text-base font-semibold text-slate-900">Details</h2>
                <dl class="mt-3 flex flex-col gap-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Owner</dt><dd class="text-right text-slate-900">{{ $gym->owner?->name }}<span class="block text-xs text-slate-500">{{ $gym->owner?->email }}</span></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Gym Email</dt><dd class="text-right text-slate-900">{{ $gym->email ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Phone</dt><dd class="text-right text-slate-900">{{ $gym->phone ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Staff & Trainers</dt><dd class="text-right text-slate-900">{{ $allTime['staff'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Messaging</dt><dd class="text-right text-slate-900">{{ $messaging->map(fn ($provider) => ['msg91' => 'SMS (MSG91)', 'ultramsg' => 'WhatsApp', 'facebook' => 'Facebook'][$provider] ?? $provider)->implode(', ') ?: 'Not set up' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Last Activity</dt><dd class="text-right text-slate-900">{{ $allTime['last_activity']?->format('d M Y') ?? '—' }}</dd></div>
                </dl>
                @if ($gym->admin_notes)
                    <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm whitespace-pre-line text-slate-700">{{ $gym->admin_notes }}</p>
                @endif
            </section>

            <section class="{{ $card }} p-5">
                <h2 class="text-base font-semibold text-slate-900">{{ $current ? 'Renew or Change Plan' : 'Add Software Plan' }}</h2>
                @if ($current)
                    <p class="mt-1 text-sm text-slate-600">Running: <span class="font-medium">{{ $current->plan_name }}</span> until {{ $current->ends_on->format('d M Y') }} ({{ $current->daysLeft() }} {{ Str::plural('day', $current->daysLeft()) }} left).</p>
                @endif
                <form method="POST" action="{{ route('admin.gyms.subscriptions.store', $gym) }}" class="mt-4 grid gap-4">
                    @csrf
                    @include('admin.gyms.partials.plan-fields', ['plans' => $plans, 'nextStart' => $nextStart])
                    <x-form.textarea name="notes" label="Notes" rows="2" maxlength="2000" />
                    <div><button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500" @disabled($plans->isEmpty())>Save Plan</button></div>
                </form>
            </section>

            <section class="{{ $card }} p-5">
                <h2 class="text-base font-semibold text-slate-900">Account Status</h2>
                <form method="POST" action="{{ route('admin.gyms.status', $gym) }}" class="mt-3 grid gap-3">
                    @csrf
                    @method('PUT')
                    @if ($gym->isSuspended())
                        <p class="text-sm text-slate-600">Let the owner and staff sign in again.</p>
                        <input type="hidden" name="action" value="activate">
                        <div><button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Activate Gym</button></div>
                    @else
                        <p class="text-sm text-slate-600">Suspending signs out the owner and every staff login of this gym until you activate it. Their data stays.</p>
                        <input type="hidden" name="action" value="suspend">
                        <x-form.input name="reason" label="Reason" maxlength="500" placeholder="e.g. Payment pending" required />
                        <div><button data-confirm="Suspend {{ $gym->name }}? Its owner and staff will be signed out." class="rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">Suspend Gym</button></div>
                    @endif
                </form>
            </section>

            @if ($canDelete)
                <section class="rounded-xl border border-rose-200 bg-white p-5">
                    <h2 class="text-base font-semibold text-rose-700">Delete Gym</h2>
                    <p class="mt-1 text-sm text-slate-600">This gym has no clients yet, so it can be deleted with its branches and logins. This cannot be undone.</p>
                    <form method="POST" action="{{ route('admin.gyms.destroy', $gym) }}" class="mt-3 grid gap-3">
                        @csrf
                        @method('DELETE')
                        <x-form.input name="confirm_name" label="Type the gym name to confirm" required />
                        <div><button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500">Delete Gym</button></div>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-layouts.admin>
