<x-analysis.page title="Enquiry Conversion Report" :branch="$selectedBranch" :hint="'Each client rep’s enquiries, conversions and sales, '.$from->format('d M Y').' – '.$to->format('d M Y').'.'">
    <x-slot:filters>
        <x-form.input name="from" label="From" type="date" :value="$from->toDateString()" class="w-40" />
        <x-form.input name="to" label="To" type="date" :value="$to->toDateString()" class="w-40" />
    </x-slot:filters>

    <x-analysis.section title="Staff conversions" hint="Sales are subscriptions invoiced in the range for the rep's clients, free trials left out.">
        <x-analysis.table
            :headers="['Emp Name', 'Total Enquiry', 'Total Conv', 'Total Subscription Sale Units', 'Units PT', 'Units GYM', 'Total Sale Amt', 'Received Amt', 'Bal Amt']"
            :rows="$rows"
            :money="[5, 6, 7]"
            empty="No enquiries or sales in this range."
        />
    </x-analysis.section>
</x-analysis.page>
