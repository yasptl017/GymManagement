@props(['genders' => [], 'ages' => [], 'levels' => [], 'what' => 'clients'])

{{-- Gender, age group and workout level breakdowns shared by the client analysis pages. --}}
<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <x-analysis.section title="By gender" :hint="'All '.$what.' by gender.'">
        <x-admin.bar-list :rows="['Male' => $genders['male'] ?? 0, 'Female' => $genders['female'] ?? 0, 'Other' => $genders['other'] ?? 0]" class="p-5" :empty="'No '.$what.' yet.'" />
    </x-analysis.section>
    <x-analysis.section title="By age group" class="xl:col-span-2" hint="Clients without a date of birth are left out.">
        <x-analysis.table :headers="['Age Group', 'Total', 'Male', 'Female', 'Other']" :rows="$ages" />
    </x-analysis.section>
    <x-analysis.section title="By workout level" class="xl:col-span-3">
        <x-analysis.table :headers="['Level', 'Total', 'Male', 'Female', 'Other']" :rows="$levels" />
    </x-analysis.section>
</div>
