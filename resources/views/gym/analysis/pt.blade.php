@php
    $stats = [
        ['label' => 'PT Subscriptions', 'value' => $figures['total']],
        ['label' => 'Active PT', 'value' => $figures['active'], 'hint' => 'Running or starting later'],
        ['label' => 'Inactive PT', 'value' => $figures['inactive'], 'hint' => 'Ended or cancelled'],
        ['label' => 'New PT Members', 'value' => $figures['new'], 'hint' => 'Started in the last 30 days'],
        ['label' => 'Without a Trainer', 'value' => $figures['unassigned']],
    ];
    $trainerOptions = $trainers->pluck('name', 'id')->all();
@endphp

<x-analysis.page title="PT Analysis" :branch="$selectedBranch" hint="Personal training subscriptions. A client's trainer is their assigned trainer.">
    <x-slot:filters>
        <x-form.select name="trainer" label="Trainer" :options="$trainerOptions" :value="$trainerId" placeholder="All Trainers" class="w-56" />
    </x-slot:filters>

    <x-analysis.stats :items="$stats" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-analysis.section title="Bounced PT members" hint="Days since their last PT subscription ended, without a new one.">
            <x-admin.bar-list :rows="$figures['bounced']" class="p-5" empty="No bounced PT members." />
        </x-analysis.section>
        <x-analysis.section title="By gender">
            <x-analysis.table :headers="['Subscriptions', ...array_values(\App\Support\EnquiryOptions::for('gender'))]" :rows="$figures['genders']" />
        </x-analysis.section>
    </div>

    <x-analysis.section title="Trainer PT">
        <x-analysis.table :headers="['Trainer', 'Total', 'Active', 'Inactive']" :rows="$figures['trainers']" empty="No PT clients are assigned to a trainer." />
    </x-analysis.section>

    <x-analysis.section title="Deactivated trainer PT" hint="PT clients still assigned to trainers who were deactivated.">
        <x-analysis.table :headers="['Trainer', 'Total', 'Active', 'Inactive']" :rows="$figures['deactivated']" empty="No PT clients with deactivated trainers." />
    </x-analysis.section>
</x-analysis.page>
