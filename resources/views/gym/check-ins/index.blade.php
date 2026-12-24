<x-layouts.admin title="Check(In/Out)" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Check(In/Out)</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Mark Your Attendance</h1>
            <p class="mt-1 text-sm text-slate-500">Search for a member by reference number, mobile number, email or member code and click "Check In" or "Check Out".</p>
        </div>
        <x-admin.branch-scope :branch="$selectedBranch" />
    </x-slot:header>

    @error('check_in')
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">{{ $message }}</div>
    @enderror

    <section class="mt-4 rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.check-ins.index') }}" class="flex flex-col gap-2 border-b border-slate-200 p-4 sm:flex-row sm:items-center">
            <label for="search_by" class="sr-only">Search By</label>
            <select id="search_by" name="search_by" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach (\App\Support\MemberCheckIn::SEARCH_BY as $value => $label)
                    <option value="{{ $value }}" @selected($searchBy === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label for="search_query" class="sr-only">Search</label>
            <input id="search_query" type="search" name="search_query" value="{{ $search }}" maxlength="120" placeholder="Search for mobile number, email, reference number or member code..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm" autofocus>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Go!</button>
        </form>

        @if ($search === '')
            <p class="p-6 text-center text-sm text-slate-500">Search for a member to mark their attendance.</p>
        @elseif ($members->isEmpty())
            <p class="p-6 text-center text-sm text-slate-500">No active member matches "{{ $search }}".</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3">Member</th>
                            <th scope="col" class="px-4 py-3">Mobile</th>
                            <th scope="col" class="px-4 py-3">Branch</th>
                            <th scope="col" class="px-4 py-3">Membership</th>
                            <th scope="col" class="px-4 py-3 text-right">Attendance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($members as $row)
                            @php($member = $row['member'])
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-slate-900">{{ $member->customer_name }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $member->code }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $member->contact_number ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $member->branch?->name }}</td>
                                <td class="px-4 py-3">
                                    @if ($member->latestSubscription)
                                        <p class="text-slate-700">{{ $member->latestSubscription->plan_name }}</p>
                                        <p @class(['text-xs', 'text-emerald-600' => $row['running'], 'text-rose-600' => ! $row['running']])>
                                            {{ $row['running'] ? 'Active until' : 'Ended' }} {{ $member->latestSubscription->end_date?->format('d M Y') }}
                                        </p>
                                    @else
                                        <span class="text-slate-500">No membership</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('gym.check-ins.store', $member) }}" class="flex justify-end gap-2">
                                        @csrf
                                        <button type="submit" name="action" value="in" @disabled($row['checked_in']) class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-500 disabled:opacity-40">Check In</button>
                                        <button type="submit" name="action" value="out" @disabled(! $row['checked_in']) class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-700 disabled:opacity-40">Check Out</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.admin>
