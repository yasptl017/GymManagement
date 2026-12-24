@php
    /**
     * Who referred the client, with a Member Id resolved to the referring client's name.
     *
     * @return array{type: string, name: string, code: ?string}
     */
    $referrerOf = function (\App\Models\Enquiry $referral) use ($referringClients): array {
        $from = $referral->referral_from;

        if ($from['type'] !== 'Member') {
            return [...$from, 'code' => null];
        }

        $client = $referringClients->get(\App\Models\Enquiry::idFromCode($from['name']) ?? 0);

        return $client === null
            ? ['type' => 'Member', 'name' => $from['name'], 'code' => null]
            : ['type' => $client->is_member ? 'Member' : 'Enquiry', 'name' => $client->customer_name, 'code' => $client->code];
    };
@endphp

<x-layouts.admin title="Client Referrals" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Client Referrals</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Client Referrals List</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Clients referred by your staff, your members or a third party.</p>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        {{-- Created date --}}
        <form method="GET" action="{{ route('gym.members.referrals') }}" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-end">
            <fieldset class="flex flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Created Date</legend>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="from" class="sr-only">From</label>
                    <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    <span class="text-xs text-slate-400">to</span>
                    <label for="to" class="sr-only">To</label>
                    <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                </div>
                <x-form.error name="to" />
            </fieldset>
            <div class="relative flex-1 sm:max-w-xs">
                <label for="referral-search" class="sr-only">Search referrals</label>
                <x-admin.icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input id="referral-search" type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Search by Mobile Number or Email Address" class="w-full rounded-lg border border-slate-300 py-2 pr-3 pl-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            </div>
            <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-700">Search</button>
            <p class="text-sm text-slate-500 sm:ml-auto">{{ $from->format('F j, Y') }} - {{ $to->format('F j, Y') }}</p>
        </form>

        @if ($referrals->isEmpty())
            <div class="flex flex-col items-center gap-2 px-6 py-16 text-center">
                <x-admin.icon name="users" class="size-10 text-slate-300" />
                <p class="text-sm font-medium text-slate-900">{{ $search !== '' ? 'No referrals match this search' : 'No referrals in these dates' }}</p>
                <p class="text-sm text-slate-500">Clients show up here when Referral by, Member Id or Third Party Referral Name is filled in on Add Enquiry or Add Member.</p>
            </div>
        @else
            {{-- Table (desktop) --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3">Client Code</th>
                            <th scope="col" class="px-4 py-3">Date of Referral</th>
                            <th scope="col" class="px-4 py-3">Referral from</th>
                            <th scope="col" class="px-4 py-3">Referral from type</th>
                            <th scope="col" class="px-4 py-3">Referred to</th>
                            <th scope="col" class="px-4 py-3">Referral No.</th>
                            <th scope="col" class="px-4 py-3">Referral Address</th>
                            <th scope="col" class="px-4 py-3">Referral Has Downloaded</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 align-top">
                        @foreach ($referrals as $referral)
                            @php($referrer = $referrerOf($referral))
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3"><x-admin.copy-code :code="$referral->code" /></td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $referral->enquiry_date->format('M j, Y') }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $referrer['name'] }}</p>
                                    @if ($referrer['code'])
                                        <p class="text-xs text-slate-500">{{ $referrer['code'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $referrer['type'] }}</span></td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('gym.enquiries.follow-ups.index', $referral) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $referral->customer_name }}</a>
                                    <p class="text-xs text-slate-500">{{ $referral->branch->name }}</p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $referral->contact_number ?? 'Not shared' }}</td>
                                <td class="max-w-64 px-4 py-3 text-xs text-slate-600">{{ $referral->full_address ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-400" title="The gym app is not connected yet.">—</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (mobile & tablet) --}}
            <ul class="divide-y divide-slate-100 lg:hidden">
                @foreach ($referrals as $referral)
                    @php($referrer = $referrerOf($referral))
                    <li class="flex flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('gym.enquiries.follow-ups.index', $referral) }}" class="block truncate font-medium text-slate-900">{{ $referral->customer_name }}</a>
                                <p class="text-xs text-slate-500">{{ $referral->contact_number ?? 'Number not shared' }} · {{ $referral->enquiry_date->format('M j, Y') }}</p>
                            </div>
                            <x-admin.copy-code :code="$referral->code" class="shrink-0" />
                        </div>
                        <p class="text-xs text-slate-600">
                            Referred by <span class="font-medium text-slate-900">{{ $referrer['name'] }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">{{ $referrer['type'] }}</span>
                        </p>
                        @if ($referral->full_address)
                            <p class="text-xs text-slate-500">{{ $referral->full_address }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($referrals->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $referrals->links() }}
                </div>
            @endif
        @endif

        <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
            {{ $referrals->total() }} {{ Str::plural('referral', $referrals->total()) }}
        </div>
    </section>
</x-layouts.admin>
