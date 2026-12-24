<x-layouts.admin title="Batchwise Attendance List" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Batch Attendance Listing', 'note' => 'Class check-ins from '.$from->format('M j, Y').' to '.$to->format('M j, Y').'.'])
        <a href="{{ route('gym.classes.batch-attendance', [...request()->query(), 'export' => 1]) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-50">
            <x-admin.icon name="document" class="size-4" /> Export to CSV
        </a>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        @include('gym.classes.partials.filter-bar', ['action' => route('gym.classes.batch-attendance'), 'notAssigned' => true, 'sources' => true])
        @include('gym.classes.partials.booking-table')
    </section>
</x-layouts.admin>
