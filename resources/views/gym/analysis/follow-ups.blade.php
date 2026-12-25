<x-analysis.page title="Follow up Analysis" :branch="$selectedBranch" :hint="'Follow-up calls made '.($from->isSameDay($to) ? 'on '.$from->format('d M Y') : $from->format('d M Y').' – '.$to->format('d M Y')).'.'">
    <x-slot:filters>
        <x-form.select name="staff" label="Assign To" :options="$employees->pluck('name', 'id')->all()" :value="$filters['staff'] ?? null" placeholder="All Staff" class="w-48" />
        <x-form.input name="from" label="From" type="date" :value="$from->toDateString()" class="w-40" />
        <x-form.input name="to" label="To" type="date" :value="$to->toDateString()" class="w-40" />
    </x-slot:filters>

    <x-analysis.stats class="xl:grid-cols-3" :items="[
        ['label' => 'Average Calls in a Day', 'value' => $figures['average']],
        ['label' => 'Highest Calls in a Day', 'value' => $figures['highest']],
        ['label' => 'Lowest Calls in a Day', 'value' => $figures['lowest']],
    ]" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-analysis.section title="Status group" hint="Done: the client was followed up again later. Open: waiting for the next call.">
            <x-admin.bar-list :rows="collect($figures['outcomes'])->except('Total')->all()" class="p-5" empty="No follow-ups in this range." />
            <p class="border-t border-slate-200 px-5 py-3 text-sm font-medium text-slate-700">Total: {{ $figures['outcomes']['Total'] }}</p>
        </x-analysis.section>
        <x-analysis.section title="Type group">
            <x-admin.bar-list :rows="$figures['types']" :series="2" class="p-5" empty="No follow-ups in this range." />
        </x-analysis.section>
    </div>

    <x-analysis.section title="Staff">
        <x-analysis.table :headers="['Staff', 'Open', 'Successful', 'Not Interested', 'Done', 'Total']" :rows="$figures['staff']" empty="No follow-ups in this range." />
    </x-analysis.section>
</x-analysis.page>
