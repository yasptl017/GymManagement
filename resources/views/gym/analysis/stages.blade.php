<x-analysis.page title="Enquiry FollowUp Stage Analysis" :branch="$selectedBranch" hint="Open enquiries by the follow-up stage they are in.">
    <x-slot:filters>
        @include('gym.analysis.partials.client-filters')
    </x-slot:filters>

    <x-analysis.stats :items="collect($figures['stages'])->map(fn (array $row, string $label): array => ['label' => $label, 'value' => $row['total'], 'hint' => 'Men '.$row['male'].' · Women '.$row['female']])->values()->all()" />

    <x-analysis.section title="Enquiry status" hint="Follow-up: not yet contacted or not reached · Trial: demo or training booked or done · Expected: waiting for confirmation or payment.">
        <x-analysis.table :headers="['Stage', 'Total', 'Male', 'Female', 'Other']" :rows="$figures['stages']" />
    </x-analysis.section>

    <x-analysis.demographics :genders="$figures['genders']" :ages="$figures['ages']" :levels="$figures['levels']" what="open enquiries" />
</x-analysis.page>
