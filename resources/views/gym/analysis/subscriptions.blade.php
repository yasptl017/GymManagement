@php
    use Illuminate\Support\Carbon;

    $repOptions = ['none' => 'Not Assigned'] + $employees->pluck('name', 'id')->all();
    $months = collect($monthly)->mapWithKeys(fn (array $row, int $month): array => [Carbon::create($year, $month)->format('F') => [
        $row['count'], $row['amount'], $row['gym_count'], $row['gym_amount'], $row['pt_count'], $row['pt_amount'],
    ]])->all();
    $months['Total'] = collect(['count', 'amount', 'gym_count', 'gym_amount', 'pt_count', 'pt_amount'])->map(fn (string $key) => collect($monthly)->sum($key))->all();
@endphp

<x-analysis.page title="Subscriptions Analysis" :branch="$selectedBranch" hint="Subscriptions sold, by invoice date. Cancelled ones are left out of the monthly billing.">
    <x-slot:filters>
        @include('gym.analysis.partials.year')
        <x-form.input name="from" label="Invoice From" type="date" :value="$filters['from'] ?? null" class="w-40" />
        <x-form.input name="to" label="Invoice To" type="date" :value="$filters['to'] ?? null" class="w-40" />
        <x-form.select name="client_rep" label="Client Rep" :options="$repOptions" :value="$filters['client_rep'] ?? null" placeholder="All Staff" class="w-44" />
        <x-form.select name="gender" label="Gender" :options="\App\Support\EnquiryOptions::for('gender')" :value="$filters['gender'] ?? null" placeholder="All" class="w-36" />
    </x-slot:filters>

    <x-analysis.section :title="'Subscriptions by month, '.$year">
        <x-admin.column-chart :columns="collect($monthly)->map(fn ($row, $month) => ['label' => Carbon::create($year, $month)->format('M'), 'title' => Carbon::create($year, $month)->format('F Y'), 'value' => $row['count']])->values()->all()" unit="subscriptions" class="p-5" />
        <x-analysis.table :headers="['Month', 'Subscriptions', 'Billing', 'Gym', 'Gym Billing', 'PT', 'PT Billing']" :rows="$months" :money="[1, 3, 5]" class="border-t border-slate-200" />
    </x-analysis.section>

    @include('gym.analysis.partials.plans', ['columns' => [
        'subscriptions' => 'Subscriptions', 'active' => 'Active', 'pending' => 'Pending', 'inactive' => 'Inactive',
        'billing' => 'Billing', 'received' => 'Amount Received', 'balance' => 'Balance',
    ]])
</x-analysis.page>
