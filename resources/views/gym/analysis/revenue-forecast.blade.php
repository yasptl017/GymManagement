@php
    $money = fn (float|int $amount): string => '₹'.number_format($amount, 2);
    $months = $forecast['months'];
    $rows = collect($months)->map(fn ($row) => [$money($row['expected']), $money($row['renewal']).' ('.$row['renewal_count'].')', $money($row['balance']).' ('.$row['balance_count'].')'])->all();
    $rows['Total'] = [$money(collect($months)->sum('expected')), $money(collect($months)->sum('renewal')), $money(collect($months)->sum('balance'))];
    $byCategory = collect($months)->map(fn ($row) => [...array_map(fn ($cell) => $money($cell[0]).' ('.$cell[1].')', array_values($row['categories'])), $money($row['renewal'])])->all();
@endphp

<x-analysis.page title="Revenue Forecast" :branch="$selectedBranch" hint="This month and the next 12: memberships ending that month (renewal at the same price) and balances due that month. Overdue balances count in this month.">
    <x-slot:filters>
        <x-form.select name="category" label="Category" :options="$categories" :value="$filters['category'] ?? null" placeholder="Select Category" class="w-48" />
        <x-form.select name="client_rep" label="Client Rep" :options="['none' => 'Not Assigned'] + $employees->pluck('name', 'id')->all()" :value="$filters['client_rep'] ?? null" placeholder="Select Client Rep" class="w-48" />
    </x-slot:filters>

    <x-analysis.stats class="xl:grid-cols-3" :items="[['label' => 'Balance Amount', 'value' => $money($forecast['balance']), 'hint' => 'Owed on all memberships']]" />

    <x-analysis.section title="Forecast by month" hint="Counts in brackets.">
        <x-analysis.table :headers="['Month', 'Total Expected Amount', 'Total Renewal Amount', 'Total Balance Amount']" :rows="$rows" />
    </x-analysis.section>

    <x-analysis.section title="Renewal breakdown category wise" hint="A plan in several categories counts in each.">
        <x-analysis.table :headers="['Month', ...array_values($categories), 'Total']" :rows="$byCategory" />
    </x-analysis.section>
</x-analysis.page>
