{{-- The Billing Analysis filters, shared with the Sales Leaderboard. Needs the billing data. --}}
@php($employeeOptions = $employees->pluck('name', 'id')->all())
<x-form.input name="from" label="From" type="date" :value="$from->toDateString()" class="w-40" />
<x-form.input name="to" label="To" type="date" :value="$to->toDateString()" class="w-40" />
<x-form.select name="plan" label="Plan" :options="$plansList->all()" :value="$filters['plan'] ?? null" placeholder="All Plans" class="w-44" />
<x-form.select name="service" label="Service" :options="\App\Support\MembershipPlanOptions::categories()" :value="$filters['service'] ?? null" placeholder="All Services" class="w-44" />
<x-form.select name="created_by" label="Created By" :options="$employeeOptions" :value="$filters['created_by'] ?? null" placeholder="All Staff" class="w-44" />
<x-form.select name="payment_mode" label="Payment Mode" :options="\App\Support\AccountOptions::PAYMENT_MODES" :value="$filters['payment_mode'] ?? null" placeholder="All Modes" class="w-40" />
<x-form.select name="bill_status" label="Status" :options="['paid' => 'Paid', 'cancel' => 'Cancel']" :value="$filters['bill_status'] ?? null" placeholder="All" class="w-32" />
<x-form.select name="client_rep" label="Client Rep" :options="['none' => 'Not Assigned'] + $employeeOptions" :value="$filters['client_rep'] ?? null" placeholder="All Staff" class="w-44" />
<x-form.select name="bill_rep" label="Bill Rep" :options="$employeeOptions" :value="$filters['bill_rep'] ?? null" placeholder="All Staff" class="w-44" />
<x-form.select name="gender" label="Gender" :options="\App\Support\EnquiryOptions::for('gender')" :value="$filters['gender'] ?? null" placeholder="All" class="w-32" />
<x-form.select name="status" label="Subscription Status" :options="['active' => 'Active', 'pending' => 'Pending', 'inactive' => 'Expired']" :value="$filters['status'] ?? null" placeholder="All" class="w-40" />
<x-form.select name="batch" label="Batch" :options="$batches->all()" :value="$filters['batch'] ?? null" placeholder="All Batches" class="w-40" />
