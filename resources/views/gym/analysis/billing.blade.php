@php
    $employeeOptions = $employees->pluck('name', 'id')->all();
    $amounts = fn (array $rows): array => collect($rows)->map(fn ($amount) => [$amount])->all();
    $staffHeaders = fn (string $first): array => [$first, 'PT Renewal', 'PT New', 'Gym Renewal', 'Gym New', 'Total'];
    $range = $from->format('d M Y').' – '.$to->format('d M Y');
@endphp

<x-analysis.page title="Billing Analysis" :branch="$selectedBranch" :hint="'Bills by invoice date, '.$range.'.'">
    <x-slot:filters>
        @include('gym.analysis.partials.billing-filters')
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
