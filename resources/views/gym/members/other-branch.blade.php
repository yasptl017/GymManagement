<x-layouts.admin title="Other Branch Members" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Other Branch Members</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Other Branch Member</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Members whose home fitness center is another of your branches, with their live session balance.</p>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.members.other-branch') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1 sm:max-w-md">
                <label for="other-branch-search" class="sr-only">Search by member phone number</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input id="other-branch-search" type="search" name="search" value="{{ $search }}" inputmode="numeric" maxlength="20" placeholder="Search By Member Phone No." class="w-full rounded-lg border border-slate-200 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <label for="other-branch-status" class="sr-only">Subscription Status</label>
            <select id="other-branch-status" name="status" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
                <option value="">Subscription Status</option>
                @foreach (['active' => 'Active Subscriptions', 'pending' => 'Pending Subscriptions', 'expired' => 'Expired Subscriptions', 'about_to_expire' => 'About to expire', 'retained' => 'Retained Subscriptions', 'used' => 'Used Subscriptions'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label for="other-branch-payment" class="sr-only">Payment Status</label>
            <select id="other-branch-payment" name="payment_status" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
                <option value="">Payment Status</option>
                @foreach (['paid' => 'Paid', 'pending' => 'Pending'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['payment_status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="bounced" value="1" @checked($filters['bounced'] ?? false) class="size-4 accent-indigo-600"> Bounced</label>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Search</button>
        </form>

        @if ($selectedBranch === null)
            <p class="border-b border-slate-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">Choose a branch in the branch switcher to see members from your other branches.</p>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Customer Name</th>
                        <th scope="col" class="px-4 py-3">Phone Number</th>
                        <th scope="col" class="px-4 py-3">Customer ID</th>
                        <th scope="col" class="px-4 py-3">Home Fitness Center</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Sessions</th>
                        <th scope="col" class="px-4 py-3 text-right">Pending Session Count</th>
                        <th scope="col" class="px-4 py-3 text-right">Consumed Session Count</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $member)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $member->customer_name }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $member->contact_number ?? 'Not shared' }}</td>
                            <td class="px-4 py-3"><x-admin.copy-code :code="$member->code" /></td>
                            <td class="px-4 py-3 text-slate-700">{{ $member->branch->name }}</td>
                            <td class="px-4 py-3 text-right text-slate-700 tabular-nums">{{ $member->session_totals['total'] }}</td>
                            <td class="px-4 py-3 text-right text-slate-700 tabular-nums">{{ $member->session_totals['pending'] }}</td>
                            <td class="px-4 py-3 text-right text-slate-700 tabular-nums">{{ $member->session_totals['consumed'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">
                                {{ $search !== '' ? 'No member from another branch has this phone number.' : 'No members from other branches.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($members->hasPages())
            <div class="border-t border-slate-200 px-5 py-3">
                {{ $members->links() }}
            </div>
        @endif
    </section>
</x-layouts.admin>
