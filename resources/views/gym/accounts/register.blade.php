@php
    use App\Support\AccountOptions;
    use App\Models\Subscription;

    $button = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50';
    $filters = $definition['filters'];
    $period = request('period', $definition['period'] ?? 'All_Data');
    $statusOptions = match ($register) {
        'receipt-register', 'advance-receipt-register', 'cash-register', 'receipt-register-log' => ['active' => 'Active', 'pending' => 'Pending', 'expired' => 'Expired'],
        'deleted-subscription-register' => [...Subscription::STATUSES, 'cancelled' => 'CANCELLED'],
        default => Subscription::STATUSES,
    };
    $subscriptionRegisters = ['subscriptions-register', 'session-register', 'expired-membership-register', 'expired-session-register', 'balance-due-register', 'trial-register', 'course-orders', 'recurring-payments-register'];
    $followUpRegisters = ['expired-membership-register', 'expired-session-register', 'balance-due-register'];
    $messaging = in_array($register, ['receipt-register', 'cash-register', 'session-register', 'balance-due-register', 'expired-membership-register', 'expired-session-register', 'receipt-register-log'], true);
    $bulkButton = 'rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50';
    $hasAction = in_array('Action', $definition['columns'], true) || in_array('Action !', $definition['columns'], true);
@endphp
<x-layouts.admin :title="$definition['heading']" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">{{ $definition['heading'] }}</h1>
            <x-admin.branch-scope :branch="$selectedBranch" />
        </div>
        <div class="flex flex-wrap gap-2">
            @if($register === 'expired-membership-register')
                <a href="{{ route('gym.accounts.registers.index', 'expired-session-register') }}" class="{{ $button }}">Expired Session Register</a>
            @endif
            @php($canExport = app(\App\Support\StaffAccess::class)->canExportRegister($register))
            @if($definition['csv'] && $canExport)
                <a href="{{ route('gym.accounts.registers.index', ['register' => $register, ...request()->query(), 'export' => 'csv']) }}" class="{{ $button }}">Export to CSV</a>
                @if($register === 'recorded-session-register')
                    <a href="{{ route('gym.accounts.registers.index', ['register' => $register, ...request()->query(), 'export' => 'incentives']) }}" class="{{ $button }}">Export Incentives CSV</a>
                @endif
            @endif
            @if($canExport)
                <a href="{{ route('gym.accounts.registers.index', ['register' => $register, ...request()->query(), 'export' => 'print']) }}" target="_blank" rel="noopener" class="{{ $button }}">Print / PDF</a>
            @endif
        </div>
    </x-slot:header>

    @include('gym.fitness-center.partials.errors')

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" class="flex flex-wrap items-end gap-3 p-4">
            <x-form.input name="search" label="Search" :value="request('search')" :placeholder="$definition['search']" class="min-w-64 flex-1" />
            @if(in_array('period', $filters, true))
                <x-form.select name="period" label="Date Range" :options="collect(AccountOptions::PERIODS)->mapWithKeys(fn (string $label, string $key): array => [$key => AccountOptions::periodLabel($key)])->all()" :value="$period" :placeholder="null" data-submit-unless="Custom" />
                <x-form.input name="from" label="From" type="date" :value="request('from')" />
                <x-form.input name="to" label="To" type="date" :value="request('to')" />
            @endif
            @foreach($filters as $filter)
                @switch($filter)
                    @case('plan_id')
                        <x-form.select name="plan_id" :label="$definition['plan'] ?? 'Membership'" :options="$options['plans']" :value="request('plan_id')" :placeholder="isset($definition['plan']) ? 'All Packages' : 'Select Membership'" />
                        @break
                    @case('service')
                        <x-form.select name="service" label="Service" :options="$options['services']" :value="request('service')" placeholder="Select Service" />
                        @break
                    @case('created_by')
                        <x-form.select name="created_by" label="Created By" :options="$options['people']" :value="request('created_by')" placeholder="Created By" />
                        @break
                    @case('client_rep')
                        <x-form.select name="client_rep" label="Client Rep" :options="$options['people']" :value="request('client_rep')" placeholder="Client Rep" />
                        @break
                    @case('actor_id')
                        <x-form.select name="actor_id" :label="$definition['actor']" :options="$options['people']" :value="request('actor_id')" placeholder="All Staff" />
                        @break
                    @case('payment_mode')
                        <x-form.select name="payment_mode" label="Payment Mode" :options="AccountOptions::PAYMENT_MODES" :value="request('payment_mode')" placeholder="Select Payment Mode" />
                        @break
                    @case('receipt_status')
                        <x-form.select name="receipt_status" label="Status" :options="['paid' => 'Paid', 'cancel' => 'Cancel']" :value="request('receipt_status')" placeholder="Status" />
                        @break
                    @case('payment_status')
                        <x-form.select name="payment_status" label="Payment Status" :options="$register === 'course-orders' ? ['paid' => 'Paid', 'failed' => 'Failed'] : ['paid' => 'Paid', 'pending' => 'Pending']" :value="request('payment_status')" placeholder="Payment Status" />
                        @break
                    @case('status')
                        <x-form.select name="status" label="Subscription Status" :options="$statusOptions" :value="request('status')" placeholder="Subscription Status" />
                        @break
                    @case('bounced')
                        <label class="flex items-center gap-2 py-2 text-sm text-slate-700"><input type="checkbox" name="bounced" value="1" @checked(request('bounced')) class="size-4 rounded border-slate-300 accent-indigo-600"> Bounced Subscriptions</label>
                        @break
                    @case('gender')
                        <x-form.select name="gender" label="Gender" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" :value="request('gender')" placeholder="Gender" />
                        @break
                    @case('date_by')
                        <x-form.select name="date_by" label="Date Filter By" :options="['invoice_date' => 'Invoice Date', 'start_date' => 'Start Date']" :value="request('date_by')" placeholder="Date Filter By" />
                        @break
                    @case('sub_type')
                        <x-form.select name="sub_type" label="Subscription Type" :options="['free' => 'Free', 'paid' => 'Paid']" :value="request('sub_type')" placeholder="Subscription Type" />
                        @break
                    @case('service_type')
                        <x-form.select name="service_type" :label="$register === 'subscriptions-register' ? 'Subscription Service Type' : 'Subscription Type'" :options="['gym' => 'Gym', 'pt' => $register === 'balance-due-register' ? 'Personal Training' : 'P.T']" :value="request('service_type')" placeholder="All" />
                        @break
                    @case('trainer_id')
                        <x-form.select name="trainer_id" label="Trainer" :options="$options['trainers']" :value="request('trainer_id')" placeholder="Select Trainer" />
                        @break
                    @case('assigned_trainer')
                        <x-form.select name="assigned_trainer" label="Assigned Trainer" :options="$options['trainers']" :value="request('assigned_trainer')" placeholder="All Trainers" />
                        @break
                    @case('attended')
                        <x-form.select name="attended" label="Client Show/No Show" :options="['1' => 'Show Client', '0' => 'Client No Show']" :value="request('attended')" placeholder="All Show" />
                        @break
                    @case('expiry')
                        <x-form.select name="expiry" label="Expiry" :options="['expired' => 'Expired', 'to_be_expired' => 'To be expired', 'bounced' => 'Bounced']" :value="request('expiry', 'expired')" :placeholder="null" />
                        @break
                    @case('customer_type')
                        <x-form.select name="customer_type" label="Customer Type" :options="['enquiry' => 'Enquiry', 'member' => 'Member']" :value="request('customer_type')" placeholder="All Type" />
                        @break
                    @case('course_type')
                        <x-form.select name="course_type" label="Course Type" :options="['free' => 'FREE', 'paid' => 'PAID']" :value="request('course_type')" placeholder="Select Course Type" />
                        @break
                    @case('batch_id')
                        <x-form.select name="batch_id" label="Batch" :options="$options['batches']" :value="request('batch_id')" placeholder="Batch List" />
                        @break
                    @case('coupon_id')
                        <x-form.select name="coupon_id" label="Coupon" :options="$options['coupons']" :value="request('coupon_id')" placeholder="All Coupon" />
                        @break
                @endswitch
            @endforeach
            <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Search</button>
            <a href="{{ route('gym.accounts.registers.index', $register) }}" class="py-2 text-sm text-indigo-600">Clear filters</a>
        </form>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm text-slate-500">
            <span>Fetched Records ({{ $items->total() }})</span>
            @if($messaging)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-slate-500"><span data-selected-count>0</span> selected</span>
                    <button type="button" data-whatsapp-open data-requires-selection disabled class="{{ $bulkButton }}">Send Customized WhatsApp</button>
                    <button type="button" data-dialog-open="sms-dialog" data-requires-selection disabled class="{{ $bulkButton }}">Send SMS</button>
                    <button type="button" data-dialog-open="notification-dialog" data-requires-selection disabled class="{{ $bulkButton }}">Send Notification</button>
                    @if(in_array($register, ['balance-due-register', 'expired-membership-register'], true))
                        <form method="POST" action="{{ route('gym.accounts.registers.reminders', $register) }}" data-selection-form="rows">
                            @csrf
                            <button type="submit" data-requires-selection disabled class="{{ $bulkButton }}">Send WhatsApp Reminders</button>
                        </form>
                    @endif
                </div>
            @endif
            @if($balanceDue !== null)
                <a href="{{ route('gym.accounts.registers.index', 'balance-due-register') }}" class="rounded-full bg-amber-50 px-3 py-1 font-medium text-amber-700 hover:bg-amber-100">Balance Amount : {{ number_format($balanceDue, 2) }}</a>
            @endif
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        @if($messaging)
                            <th scope="col" class="w-10 p-3"><input type="checkbox" data-select-all aria-label="Select all" class="size-4 rounded border-slate-300 accent-indigo-600"></th>
                        @endif
                        @foreach($columns as $column)
                            <th scope="col" class="whitespace-nowrap p-3">{{ $column }}</th>
                        @endforeach
                        @if($hasAction)
                            <th scope="col" class="p-3">Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr>
                            @if($messaging)
                                <td class="p-3">@if($row['member_id'])<input type="checkbox" value="{{ $row['id'] }}" data-client-id="{{ $row['member_id'] }}" data-select-row aria-label="Select row" class="size-4 rounded border-slate-300 accent-indigo-600">@endif</td>
                            @endif
                            @foreach($columns as $column)
                                <td class="whitespace-nowrap p-3">
                                    @if($column === 'Customer Name' && $row['subscription_id'])
                                        <a href="{{ route('gym.accounts.subscriptions.show', $row['subscription_id']) }}" class="font-medium text-indigo-600 hover:underline">{{ $row['cells'][$column] ?? '—' }}</a>
                                    @else
                                        {{ ($row['cells'][$column] ?? null) === null || ($row['cells'][$column] ?? '') === '' ? '—' : $row['cells'][$column] }}
                                    @endif
                                </td>
                            @endforeach
                            @if($hasAction)
                                <td class="p-3">
                                    @if($row['subscription_id'])
                                        <div class="flex gap-3 whitespace-nowrap">
                                            <a href="{{ route('gym.accounts.subscriptions.show', $row['subscription_id']) }}" class="font-medium text-indigo-600">{{ in_array($register, $followUpRegisters, true) ? 'See Receipts' : 'Edit' }}</a>
                                            @if($row['model'] === 'AccountReceipt')
                                                <a href="{{ route('gym.accounts.receipts.print', $row['id']) }}" target="_blank" rel="noopener" class="font-medium text-indigo-600">Print Receipt</a>
                                            @endif
                                            @if(in_array($register, $subscriptionRegisters, true))
                                                <a href="{{ route('gym.accounts.subscriptions.invoice', $row['subscription_id']) }}" target="_blank" rel="noopener" class="font-medium text-indigo-600">See Invoice</a>
                                            @endif
                                            @if(in_array($register, $followUpRegisters, true) && $row['member_id'])
                                                <a href="{{ route('gym.enquiries.follow-ups.index', $row['member_id']) }}" class="font-medium text-indigo-600">Add Follow Up</a>
                                            @endif
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + ($hasAction ? 1 : 0) + ($messaging ? 1 : 0) }}" class="p-14 text-center text-slate-500">No records found for these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $items->links() }}</div>
    </section>
    @if($messaging)
        @include('gym.enquiries.partials.message-dialogs')
        @include('gym.enquiries.partials.whatsapp-dialog')
    @endif
</x-layouts.admin>
