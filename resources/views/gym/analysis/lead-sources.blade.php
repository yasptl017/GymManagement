<x-analysis.page title="Lead Source Analysis" :branch="$selectedBranch" :hint="'Enquiries made '.$from->format('d M Y').' – '.$to->format('d M Y').', and how many converted.'">
    <x-slot:actions>
        <a href="{{ route('gym.analysis.lead-sources', [...request()->query(), 'export' => 1]) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> Export CSV
        </a>
    </x-slot:actions>
    <x-slot:filters>
        <x-form.select name="period" label="Period" :options="['Last_30_Days' => 'Last 30 Days', 'Custom' => 'Custom']" :value="$period" :placeholder="null" class="w-40" />
        <div data-show-if="period=Custom" @class(["flex flex-wrap items-end gap-3", "hidden" => $period !== "Custom"])>
            <x-form.input name="from" label="From" type="date" :value="$period === 'Custom' ? $from->toDateString() : null" class="w-40" />
            <x-form.input name="to" label="To" type="date" :value="$period === 'Custom' ? $to->toDateString() : null" class="w-40" />
        </div>
    </x-slot:filters>

    <x-analysis.section title="Lead sources" hint="Spot conversion: converted on the day of the enquiry. Base price is the plan's price before discount.">
        <x-analysis.table :headers="$columns" :rows="collect($rows)->map(fn ($row) => [...array_slice(array_values($row), 0, 6), $row['rate'].'%', $row['base'], $row['sale']])->all()" :money="[7, 8]" />
    </x-analysis.section>
</x-analysis.page>
