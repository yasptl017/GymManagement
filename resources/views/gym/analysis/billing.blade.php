@php
    $employeeOptions = $employees->pluck('name', 'id')->all();
    $amounts = fn (array $rows): array => collect($rows)->map(fn ($amount) => [$amount])->all();
    $staffHeaders = fn (string $first): array => [$first, 'PT Renewal', 'PT New', 'Gym Renewal', 'Gym New', 'Total'];
    $range = $from->format('d M Y').' – '.$to->format('d M Y');
@endphp

<x-analysis.page title="Billing Analysis" :branch="$selectedBranch" :hint="'Bills by invoice date, '.$range.'.'">
    <x-slot:filters>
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
    </x-slot:filters>

    <x-analysis.stats class="xl:grid-cols-4" :items="collect($totals)->map(fn ($amount, $label) => ['label' => $label, 'value' => '₹'.number_format($amount, 2)])->values()->all()" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-analysis.section title="Collection services" hint="Received against these bills." class="xl:col-span-3">
            <x-analysis.table :headers="['Service', 'New Membership', 'Renewal', 'Total']" :rows="$services" :money="true" />
        </x-analysis.section>
        <x-analysis.section title="Source of promotion" hint="Billed amount." class="xl:col-span-2">
            <x-analysis.table :headers="['Source', 'Amount']" :rows="$amounts($sources)" :money="true" />
        </x-analysis.section>
        <x-analysis.section title="Mode of payments" hint="Received amount.">
            <x-analysis.table :headers="['Payment Mode', 'Amount']" :rows="$amounts($modes)" :money="true" />
        </x-analysis.section>
    </div>

    @include('gym.analysis.partials.plans', ['columns' => [
        'subscriptions' => 'Subscriptions', 'active' => 'Active', 'pending' => 'Pending', 'inactive' => 'Inactive',
        'new' => 'New', 'renewal' => 'Renewal', 'received' => 'Total Paid', 'billing' => 'Total Bill',
    ]])

    <x-analysis.section title="Bills by bill rep" hint="Billed amount.">
        <x-analysis.table :headers="$staffHeaders('Bill Rep')" :rows="$billReps" :money="true" empty="No bills in this range." />
    </x-analysis.section>

    <x-analysis.section title="Target analysis" :hint="'Staff targets for '.$from->format('F Y').' against what each staff member billed that month.'">
        <x-analysis.table
            :headers="['Staff · Target Type', 'Target', 'Achieved', 'Achieved %', 'Commission']"
            :rows="collect($targets)->mapWithKeys(fn ($row) => [$row['name'].' · '.$row['type'] => [$row['target'], $row['achieved'], $row['percent'].'%', $row['commission']]])->all()"
            :money="[0, 1, 3]"
            empty="No staff targets were set for this month."
        />
    </x-analysis.section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-analysis.section title="Bills by client rep" hint="Billed amount.">
            <x-analysis.table :headers="$staffHeaders('Client Rep')" :rows="$clientReps" :money="true" empty="No bills in this range." />
        </x-analysis.section>
        <x-analysis.section title="Bills created by" hint="Received amount, by who recorded the payment.">
            <x-analysis.table :headers="$staffHeaders('Created By')" :rows="$createdBy" :money="true" empty="No payments in this range." />
        </x-analysis.section>
    </div>
</x-analysis.page>
