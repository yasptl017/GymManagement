@php
    use Illuminate\Support\Carbon;

    $employeeOptions = $employees->pluck('name', 'id')->all();
    $money = fn (float|int $amount): string => '₹'.number_format($amount, 2);
    $pair = fn (array $value): string => $money($value[0]).' ('.$value[1].')';
    $query = array_filter(['year' => $year, 'month' => $month, 'client_rep' => $filters['client_rep'] ?? null, 'bill_rep' => $filters['bill_rep'] ?? null]);
    $summary = [
        'New Enquiries' => $summary['enquiries'],
        'Open Enquiries' => $summary['open'],
        'Clients Converted (Gym-New)' => $summary['converted_gym'],
        'Clients Converted (PT-New)' => $summary['converted_pt'],
        'New Amount Received (Gym)' => $pair($summary['new_gym']),
        'New Amount Received (PT)' => $pair($summary['new_pt']),
        'Renewal Amount Received (Gym)' => $pair($summary['renewal_gym']),
        'Renewal Amount Received (PT)' => $pair($summary['renewal_pt']),
    ];
@endphp

<x-analysis.page title="Daily Collection Analysis" :branch="$selectedBranch" :hint="$from->format('F Y').', day by day.'">
    <x-slot:actions>
        <a href="{{ route('gym.analysis.daily-collection', [...$query, 'export' => 1]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> Export CSV
        </a>
        <a href="{{ route('gym.analysis.daily-collection', [...$query, 'print' => 1]) }}" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> PDF
        </a>
    </x-slot:actions>
    <x-slot:filters>
        @include('gym.analysis.partials.year')
        <x-form.select name="month" label="Month" :options="\App\Support\StaffOptions::MONTHS" :value="$month" :placeholder="null" class="w-40" />
        <x-form.select name="client_rep" label="Client Rep" :options="['none' => 'Not Assigned'] + $employeeOptions" :value="$filters['client_rep'] ?? null" placeholder="All Staff" class="w-44" />
        <x-form.select name="bill_rep" label="Bill Rep" :options="$employeeOptions" :value="$filters['bill_rep'] ?? null" placeholder="All Staff" class="w-44" />
    </x-slot:filters>

    <x-analysis.stats class="xl:grid-cols-3" :items="collect($totals)->map(fn ($amount, $label) => ['label' => $label, 'value' => $money($amount)])->values()->all()" />

    <x-analysis.section title="Total summary" hint="Amounts with the number of subscriptions in brackets.">
        <dl class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4">
            @foreach ($summary as $label => $value)
                <div class="px-5 py-3">
                    <dt class="text-xs text-slate-500">{{ $label }}</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900 tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </x-analysis.section>

    <x-analysis.section title="Daily collection">
        <x-analysis.table
            :headers="['Date', 'New Enquiries', 'Billing', 'Amount Received', 'Spot Conversion', 'Total Converted', 'New Gym', 'New PT', 'Renewal Gym', 'Renewal PT']"
            :rows="$days->mapWithKeys(fn ($row, $date) => [Carbon::parse($date)->format('d M, D') => [
                $row['enquiries'], $money($row['billing']), $money($row['received']), $money($row['spot']).' ('.$row['spot_count'].')', $row['converted'],
                $pair($row['new_gym']), $pair($row['new_pt']), $pair($row['renewal_gym']), $pair($row['renewal_pt']),
            ]])->all()"
        />
    </x-analysis.section>
</x-analysis.page>
