@php
    use App\Support\AppointmentOptions;
    use App\Support\EnquiryOptions;
    use App\Support\GymDashboard;

    $money = fn (float|int $value): string => '₹'.number_format($value, 2);
    $register = fn (string $key, array $query = []): string => route('gym.accounts.registers.index', [$key, ...$query]);
    $input = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $panel = 'rounded-xl border border-slate-200 bg-white';
    $yesterday = today()->subDay()->toDateString();
    $rangeLabel = $from->isSameDay($to) ? $from->format('M j, Y') : $from->format('M j').' – '.$to->format('M j, Y');

    $actions = array_filter([
        ['Add Enquiry', 'gym.enquiries.create', [], 'plus', 'bg-indigo-600 text-white hover:bg-indigo-500'],
        ['Quick Billing', 'gym.billing.create', [], 'credit-card', 'bg-emerald-600 text-white hover:bg-emerald-500'],
        ['Receipts', 'gym.accounts.registers.index', ['receipt-register'], 'document', 'bg-white text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50'],
        ['Quick Follow Up', 'gym.follow-ups.index', [], 'chat', 'bg-sky-600 text-white hover:bg-sky-500'],
        ['QR Codes & Links', 'gym.qr-codes.index', [], 'copy', 'bg-white text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50'],
        ['Check(In/Out)', 'gym.check-ins.index', [], 'clock', 'bg-white text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50'],
        ['Add Quick Member', 'gym.members.quick-create', [], 'users', 'bg-slate-900 text-white hover:bg-slate-700'],
    ], fn (array $action): bool => $can($action[1], ['register' => $action[2][0] ?? null]));

    $alerts = array_filter([
        ['Irregular Members', 'gym.attendance-reports.clients', [], ['irregular_member' => 1]],
        ['Balance Due Register', 'gym.accounts.registers.index', ['balance-due-register'], ['period' => 'All_Data']],
        ['Upcoming Renewals', 'gym.accounts.registers.index', ['expired-membership-register'], ['expiry' => 'to_be_expired', 'period' => 'All_Data']],
        ['Missed Follow-ups of 60 days', 'gym.follow-ups.index', [], ['mode' => 'due', 'from' => today()->subDays(60)->toDateString(), 'to' => $yesterday]],
        ['Expired Membership Register', 'gym.accounts.registers.index', ['expired-membership-register'], ['period' => 'All_Data']],
        ['Pending Renewals (More than 7 days)', 'gym.accounts.registers.index', ['expired-membership-register'], ['expiry' => 'bounced', 'period' => 'All_Data']],
        ['View Branch Analysis', 'gym.branches.analysis', [], []],
    ], fn (array $alert): bool => $can($alert[1], ['register' => $alert[2][0] ?? null]));

    $cardList = [
        ["Today's Collection", $money($cards['today_collection']), today()->format('d-M-Y'), $register('receipt-register', ['period' => 'Today']), true],
        ["Current Month's Collection", $money($cards['month_collection']), today()->format('F').' Month', $register('receipt-register', ['period' => 'This_Month']), true],
        ["Current Year's Collection", $money($cards['year_collection']), 'Year '.today()->year, $register('receipt-register', ['period' => 'Custom', 'from' => today()->startOfYear()->toDateString(), 'to' => today()->toDateString()]), true],
        ['Balance Amount', $money($cards['balance']), 'Still to collect', $register('balance-due-register', ['period' => 'All_Data']), true],
        ['Active Gym Subscriptions', number_format($cards['active_subscriptions']), 'Running today', route('gym.subscriptions.index', ['status' => ['active']]), false],
        ['Expired Gym Subscriptions', number_format($cards['expired_subscriptions']), 'Not renewed', $register('expired-membership-register', ['period' => 'All_Data']), false],
        ['Total Open Enquiries', number_format($cards['open_enquiries']), 'Not yet members', route('gym.enquiries.index', ['status' => 'open']), false],
        ['Total Active Members', number_format($cards['active_members']), 'With a running membership', route('gym.members.index', ['member_status' => 'live']), false],
        ['Present Check-ins', number_format($cards['present_check_ins']), "View Today's Check-ins", route('gym.attendance-reports.clients', ['current_traffic' => 1]), false],
        ['Active PT Subscriptions', number_format($cards['active_pt_subscriptions']), 'Personal training', $register('session-register', ['period' => 'All_Data']), false],
        ['Expired PT Subscriptions', number_format($cards['expired_pt_subscriptions']), 'Personal training', $register('expired-session-register', ['period' => 'All_Data']), false],
    ];
@endphp

<x-layouts.admin title="Dashboard" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $gym->name }}</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Here's what's happening at your gym today, {{ today()->format('l, F j') }}.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach ($actions as [$label, $route, $parameters, $icon, $classes])
                <a href="{{ route($route, $parameters) }}" class="inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium shadow-xs {{ $classes }}">
                    <x-admin.icon :name="$icon" class="size-4" /> {{ $label }}
                </a>
            @endforeach
        </div>
    </x-slot:header>

    {{-- Shortcuts to the registers that need attention --}}
    @if ($alerts)
        <nav aria-label="Registers that need attention" class="flex flex-wrap gap-2">
            @foreach ($alerts as [$label, $route, $parameters, $query])
                <a href="{{ route($route, [...$parameters, ...$query]) }}" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:border-indigo-300 hover:text-indigo-700">{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    {{-- Present checked-in clients --}}
    <section class="{{ $panel }} p-5" aria-labelledby="present-heading">
        <h2 id="present-heading" class="text-sm font-semibold text-slate-900">Present Checked In Clients Analysis</h2>
        <p class="text-xs text-slate-500">Clients who are inside the premises right now.</p>
        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ([['Clients with Expired Membership', 'expired', 'text-rose-600'], ['Client with About to Expire Membership', 'about_to_expire', 'text-amber-600'], ['Client with Balance Payments', 'balance_due', 'text-indigo-600']] as [$label, $key, $tone])
                <div class="rounded-lg border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
                    <p class="mt-1 text-3xl font-semibold tabular-nums {{ $tone }}">{{ number_format($present[$key]) }}</p>
                    <a href="{{ route('gym.attendance-reports.clients', ['current_traffic' => 1, 'present_checkin' => [$key]]) }}" class="mt-1 inline-block text-xs font-medium text-indigo-600 hover:text-indigo-500">View Clients</a>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Summary cards --}}
    <section aria-label="Summary" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cardList as [$label, $value, $hint, $url, $isMoney])
            @continue($isMoney && ! $showsMoney)
            <a href="{{ $url }}" class="group rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-300">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900 tabular-nums">{{ $value }}</p>
                <p class="text-xs text-slate-400 group-hover:text-indigo-600">{{ $hint }}</p>
            </a>
        @endforeach
    </section>

    {{-- Filters for the follow-ups and appointments below --}}
    <form method="GET" action="{{ route('gym.dashboard') }}" class="flex flex-col gap-2 rounded-xl bg-slate-900 p-4 text-white lg:flex-row lg:flex-wrap lg:items-center" aria-label="Follow up and appointment filters">
        <h2 class="mr-auto text-base font-semibold">Filters <span class="text-sm font-normal text-slate-300">{{ $rangeLabel }}</span></h2>
        <label for="range" class="sr-only">Date range</label>
        <select id="range" name="range" class="{{ $input }} text-slate-900">
            @foreach (GymDashboard::RANGES as $value => [$label])
                <option value="{{ $value }}" @selected($range === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div data-show-if="range=custom" @class(['flex items-center gap-2', 'hidden' => $range !== 'custom'])>
            <label class="text-xs text-slate-300" for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $input }} text-slate-900">
            <label class="text-xs text-slate-300" for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $input }} text-slate-900">
        </div>
        @if ($isOwner)
            <label for="staff" class="sr-only">Staff</label>
            <select id="staff" name="staff" class="{{ $input }} text-slate-900">
                <option value="">All Staff</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" @selected((int) ($filters['staff'] ?? 0) === $employee->id)>{{ $employee->name }}</option>
                @endforeach
            </select>
        @endif
        @foreach (['batch_range', 'batch_from', 'batch_to'] as $kept)
            @isset($filters[$kept])
                <input type="hidden" name="{{ $kept }}" value="{{ $filters[$kept] }}">
            @endisset
        @endforeach
        <button type="submit" class="rounded-lg bg-white px-4 py-2 text-sm font-medium text-slate-900 hover:bg-slate-100">Submit</button>
        <x-form.error name="to" />
    </form>

    {{-- Expected payments --}}
    <section class="{{ $panel }}" aria-labelledby="expected-heading">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 lg:flex-row lg:items-center">
            <div class="mr-auto">
                <h2 id="expected-heading" class="text-base font-semibold text-slate-900">Expected Payments <span class="text-sm font-normal text-slate-500">(Total Payments: {{ $expected['count'] }}, Total Amount: {{ $money($expected['total']) }})</span></h2>
                <p class="text-xs text-slate-500">Total Amount: {{ $money($expected['total']) }} | Renewals: {{ $money($expected['renewals']) }} | Balance: {{ $money($expected['balance']) }} | New: {{ $money($expected['new']) }}</p>
            </div>
            <form method="GET" action="{{ route('gym.dashboard') }}" class="flex gap-2">
                @foreach (collect($filters)->except('payment_type') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="payment_type" class="sr-only">Follow up type</label>
                <select id="payment_type" name="payment_type" class="{{ $input }}">
                    <option value="">Select Follow Up Type</option>
                    @foreach (EnquiryOptions::for('followup_type') as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['payment_type'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Go</button>
            </form>
            <a href="{{ route('gym.follow-ups.index', ['mode' => 'expected']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">See All Follow Ups</a>
        </div>
        @include('gym.dashboard.follow-up-table', ['rows' => $expected['followUps'], 'expected' => true, 'empty' => 'No payments are expected in these dates.'])
    </section>

    {{-- My follow ups --}}
    <section class="{{ $panel }}" aria-labelledby="follow-ups-heading">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 lg:flex-row lg:items-center">
            <h2 id="follow-ups-heading" class="mr-auto text-base font-semibold text-slate-900">My Follow Up <span class="text-sm font-normal text-slate-500">Total Follow Ups ({{ $followUps['count'] }})</span></h2>
            <form method="GET" action="{{ route('gym.dashboard') }}" class="flex flex-wrap gap-2">
                @foreach (collect($filters)->except(['followup_type', 'convertibility']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="followup_type" class="sr-only">Follow up type</label>
                <select id="followup_type" name="followup_type" class="{{ $input }}">
                    <option value="">Select Follow Up Type</option>
                    @foreach (EnquiryOptions::for('followup_type') as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['followup_type'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="convertibility" class="sr-only">Convertibility</label>
                <select id="convertibility" name="convertibility" class="{{ $input }}">
                    <option value="">Select Convertibility</option>
                    @foreach (EnquiryOptions::for('convertibility') as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['convertibility'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Go</button>
            </form>
            <a href="{{ route('gym.follow-ups.index', ['mode' => 'due']) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">See All Follow Ups</a>
        </div>
        @include('gym.dashboard.follow-up-table', ['rows' => $followUps['followUps'], 'expected' => false, 'empty' => 'No follow ups are due in these dates.'])
    </section>

    {{-- My appointments --}}
    <section class="{{ $panel }}" aria-labelledby="appointments-heading">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 lg:flex-row lg:items-center">
            <h2 id="appointments-heading" class="mr-auto text-base font-semibold text-slate-900">My Appointment <span class="text-sm font-normal text-slate-500">Total Appointments ({{ $appointments['count'] }})</span></h2>
            <form method="GET" action="{{ route('gym.dashboard') }}" class="flex flex-wrap gap-2">
                @foreach (collect($filters)->except(['appointment_status', 'appointment_purpose']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="appointment_status" class="sr-only">Status</label>
                <select id="appointment_status" name="appointment_status" class="{{ $input }}">
                    <option value="">All Status</option>
                    @foreach (AppointmentOptions::for('status') as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['appointment_status'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <label for="appointment_purpose" class="sr-only">Purpose</label>
                <select id="appointment_purpose" name="appointment_purpose" class="{{ $input }}">
                    <option value="">All purpose</option>
                    @foreach (AppointmentOptions::for('purpose') as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['appointment_purpose'] ?? null) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Go</button>
            </form>
            <a href="{{ route('gym.appointments.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">See All Appointments</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Type</th>
                        <th scope="col" class="px-4 py-3">Name &amp; Number</th>
                        <th scope="col" class="px-4 py-3">Appointment Date</th>
                        <th scope="col" class="px-4 py-3">Appointment With</th>
                        <th scope="col" class="px-4 py-3">Room</th>
                        <th scope="col" class="px-4 py-3">Comments</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @forelse ($appointments['appointments'] as $appointment)
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ AppointmentOptions::label('purpose', $appointment->purpose) }}</td>
                            <td class="px-4 py-3"><p class="font-medium text-slate-900">{{ $appointment->enquiry?->customer_name ?? $appointment->customer_code }}</p><p class="text-xs text-slate-500">{{ $appointment->enquiry?->contact_number }}</p></td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $appointment->appointment_date->format('M j, Y') }} · {{ substr((string) $appointment->start_time, 0, 5) }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $appointment->handledBy?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $appointment->room_no ?: '—' }}</td>
                            <td class="max-w-64 px-4 py-3 text-xs text-slate-600">{{ Str::limit($appointment->comments, 80) }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ AppointmentOptions::label('status', $appointment->status) }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('gym.appointments.index', ['date' => $appointment->appointment_date->toDateString()]) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">No appointments in these dates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Today's batches --}}
    <section class="{{ $panel }}" aria-labelledby="batches-heading">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 lg:flex-row lg:items-center">
            <h2 id="batches-heading" class="mr-auto text-base font-semibold text-slate-900">Today's Batches <span class="text-sm font-normal text-slate-500">({{ $batches->count() }}) Batchwise Attendance</span></h2>
            <form method="GET" action="{{ route('gym.dashboard') }}" class="flex flex-wrap items-center gap-2">
                @foreach (collect($filters)->except(['batch_range', 'batch_from', 'batch_to']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="batch_range" class="sr-only">Batch dates</label>
                <select id="batch_range" name="batch_range" class="{{ $input }}">
                    @foreach (GymDashboard::BATCH_RANGES as $value => [$label])
                        <option value="{{ $value }}" @selected($batchRange === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div data-show-if="batch_range=custom" @class(['flex items-center gap-2', 'hidden' => $batchRange !== 'custom'])>
                    <label class="sr-only" for="batch_from">From</label>
                    <input id="batch_from" type="date" name="batch_from" value="{{ $batchFrom->toDateString() }}" class="{{ $input }}">
                    <label class="sr-only" for="batch_to">To</label>
                    <input id="batch_to" type="date" name="batch_to" value="{{ $batchTo->toDateString() }}" class="{{ $input }}">
                </div>
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Submit</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Batch Name</th>
                        <th scope="col" class="px-4 py-3">Conducted By</th>
                        <th scope="col" class="px-4 py-3">Time</th>
                        <th scope="col" class="px-4 py-3 text-right">Total Check-ins</th>
                        <th scope="col" class="px-4 py-3 text-right">Active</th>
                        <th scope="col" class="px-4 py-3 text-right">Expired</th>
                        <th scope="col" class="px-4 py-3 text-right">Membership Not Assigned</th>
                        <th scope="col" class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($batches as $row)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $row['batch']->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $row['batch']->trainers->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $row['batch']->time_label }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['check_ins'] }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700 tabular-nums">{{ $row['active'] }}</td>
                            <td class="px-4 py-3 text-right text-rose-700 tabular-nums">{{ $row['expired'] }}</td>
                            <td class="px-4 py-3 text-right text-amber-700 tabular-nums">{{ $row['not_assigned'] }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('gym.classes.batch-attendance', ['batch' => $row['batch']->id, 'from' => $batchFrom->toDateString(), 'to' => $batchTo->toDateString()]) }}" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Attendance</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">No batches run in these dates.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- Current traffic --}}
        <section class="{{ $panel }}" aria-labelledby="traffic-heading">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 id="traffic-heading" class="text-base font-semibold text-slate-900">Current Traffic <span class="text-sm font-normal text-slate-500">({{ today()->format('d-M-Y') }})</span></h2>
                <a href="{{ route('gym.attendance-reports.clients', ['current_traffic' => 1]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">See Traffic Insights</a>
            </div>
            <div class="p-5">
                <p class="text-xs text-slate-500">Present Traffic</p>
                <p class="text-4xl font-semibold text-slate-900 tabular-nums">{{ $traffic['present'] }}</p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $traffic['rate'] === null ? 'Capacity not set' : $traffic['rate'].'% full' }}">
                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $traffic['rate'] ?? 0) }}%"></div>
                </div>
                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between py-2"><dt class="text-slate-500">Traffic Rate</dt><dd class="font-medium text-slate-900">{{ $traffic['rate'] === null ? 'Set the capacity in Fitness Center' : $traffic['rate'].'% full' }}</dd></div>
                    <div class="flex justify-between py-2"><dt class="text-slate-500">Total Men</dt><dd class="font-medium tabular-nums">{{ $traffic['men'] }}</dd></div>
                    <div class="flex justify-between py-2"><dt class="text-slate-500">Total Women</dt><dd class="font-medium tabular-nums">{{ $traffic['women'] }}</dd></div>
                    <div class="flex justify-between py-2"><dt class="text-slate-500">Total Other</dt><dd class="font-medium tabular-nums">{{ $traffic['other'] }}</dd></div>
                    <div class="flex justify-between py-2"><dt class="text-slate-500">Gender not specified</dt><dd class="font-medium tabular-nums">{{ $traffic['unspecified'] }}</dd></div>
                </dl>
            </div>
        </section>

        {{-- Quick links --}}
        <section class="{{ $panel }}" aria-labelledby="quick-links-heading">
            <h2 id="quick-links-heading" class="border-b border-slate-200 px-5 py-4 text-base font-semibold text-slate-900">Quick Links</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                <li><a href="{{ route('gym.attendance-reports.clients', ['from' => $yesterday, 'to' => $yesterday, 'subscription_status' => ['inactive']]) }}" class="block px-5 py-3 text-slate-700 hover:bg-slate-50 hover:text-indigo-700">Members who checked in yesterday whose membership got expired</a></li>
                <li><a href="{{ route('gym.attendance-reports.clients', ['from' => $yesterday, 'to' => $yesterday, 'balance_payment' => 1]) }}" class="block px-5 py-3 text-slate-700 hover:bg-slate-50 hover:text-indigo-700">Members who checked in yesterday whose balance payment is pending</a></li>
                <li><a href="{{ route('gym.follow-ups.index', ['mode' => 'due', 'from' => $yesterday, 'to' => $yesterday]) }}" class="block px-5 py-3 text-slate-700 hover:bg-slate-50 hover:text-indigo-700">Yesterday's Missed Follow ups</a></li>
                <li><a href="{{ route('gym.follow-ups.index', ['mode' => 'due', 'to' => $yesterday]) }}" class="block px-5 py-3 text-slate-700 hover:bg-slate-50 hover:text-indigo-700">Missed Follow ups Overall</a></li>
            </ul>
        </section>

        {{-- Trainers in the gym --}}
        <section class="{{ $panel }}" aria-labelledby="live-trainers-heading">
            <h2 id="live-trainers-heading" class="border-b border-slate-200 px-5 py-4 text-base font-semibold text-slate-900">Trainers in the Gym</h2>
            @if ($liveTrainers->isEmpty())
                <div class="px-5 py-8 text-center">
                    <p class="text-sm font-medium text-slate-900">No Trainer is in the Gym right now!</p>
                    <p class="mt-2 text-xs text-slate-500">Make sure your trainers have checked in, so members know which trainers are in the gym right now.</p>
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($liveTrainers as $visit)
                        <li class="flex items-center justify-between px-5 py-3 text-sm"><span class="font-medium text-slate-900">{{ $visit->trainer?->name }}</span><span class="text-xs text-slate-500">since {{ $visit->checked_in_at->format('g:i A') }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
        @include('gym.dashboard.subscription-list', ['title' => 'Expired Subscriptions', 'id' => 'expired', 'rows' => $expiredSubscriptions, 'dateLabel' => 'Expired On', 'all' => $register('expired-membership-register', ['period' => 'All_Data']), 'empty' => 'No expired memberships.'])
        @include('gym.dashboard.subscription-list', ['title' => 'Upcoming Renewals', 'id' => 'renewals', 'rows' => $upcomingRenewals, 'dateLabel' => 'Ends On', 'all' => $register('expired-membership-register', ['expiry' => 'to_be_expired', 'period' => 'All_Data']), 'empty' => 'No memberships end this week.'])

        @foreach ([["Today's Birthdays", 'birthdays', $birthdays, 'No birthdays today.'], ["Today's Members Anniversaries", 'anniversaries', $anniversaries, 'No anniversaries today.']] as [$title, $id, $people, $empty])
            <section class="{{ $panel }}" aria-labelledby="{{ $id }}-heading">
                <h2 id="{{ $id }}-heading" class="border-b border-slate-200 px-5 py-4 text-base font-semibold text-slate-900">{{ $title }}</h2>
                <ul class="divide-y divide-slate-100">
                    @forelse ($people as $person)
                        <li class="flex items-center justify-between gap-2 px-5 py-3 text-sm">
                            <span class="min-w-0"><span class="block truncate font-medium text-slate-900">{{ $person->customer_name }}</span><span class="text-xs text-slate-500">{{ $person->contact_number }}</span></span>
                            @if ($person->whatsapp_url)
                                <a href="{{ $person->whatsapp_url }}" target="_blank" rel="noopener noreferrer" class="shrink-0 text-xs font-medium text-emerald-700 hover:text-emerald-600">WhatsApp</a>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">{{ $empty }}</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
    @include('gym.enquiries.partials.follow-up-dialog', ['employeeOptions' => app(\App\Support\BranchContext::class)->employees()->pluck('name', 'id')->all(), 'currentUserId' => auth()->id()])
</x-layouts.admin>
