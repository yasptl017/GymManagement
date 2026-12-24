<x-layouts.admin title="Classes Calender" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        @include('gym.classes.partials.header', ['heading' => 'Classes Calender', 'note' => 'Week of '.$start->format('F j, Y').'.'])
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('gym.classes.calendar') }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 p-4">
            <input type="hidden" name="week" value="{{ $start->toDateString() }}">
            <label class="sr-only" for="trainer">Trainer</label>
            <select id="trainer" name="trainer" data-submit-unless="__never" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm">
                <option value="">Select Trainer</option>
                @foreach ($trainers as $trainer)
                    <option value="{{ $trainer->id }}" @selected((int) ($filters['trainer'] ?? 0) === $trainer->id)>{{ $trainer->name }}</option>
                @endforeach
            </select>
            <div class="ml-auto flex gap-2 text-sm">
                <a href="{{ route('gym.classes.calendar', [...$filters, 'week' => $start->copy()->subWeek()->toDateString()]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">&larr; Previous week</a>
                <a href="{{ route('gym.classes.calendar', array_filter(['trainer' => $filters['trainer'] ?? null])) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">This week</a>
                <a href="{{ route('gym.classes.calendar', [...$filters, 'week' => $start->copy()->addWeek()->toDateString()]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50">Next week &rarr;</a>
            </div>
        </form>

        <div class="grid grid-cols-1 divide-y divide-slate-100 md:grid-cols-7 md:divide-x md:divide-y-0">
            @foreach ($days as $day)
                <div @class(['flex min-h-40 flex-col gap-2 p-3', 'bg-indigo-50/40' => $day->isToday()])>
                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ $day->format('D') }} <span class="text-slate-900">{{ $day->format('j M') }}</span></p>
                    @forelse ($batches->filter(fn ($batch) => $batch->runsOn($day)) as $batch)
                        @php($taken = $booked[$batch->id.'|'.$day->toDateString()] ?? 0)
                        <a href="{{ route('gym.classes.bookings.index', ['date' => $day->toDateString(), 'batch' => $batch->id]) }}" class="rounded-lg border border-slate-200 bg-white p-2 text-xs shadow-xs hover:border-indigo-300">
                            <p class="font-semibold text-slate-900">{{ $batch->name }}</p>
                            <p class="text-slate-500">{{ $batch->time_label }}</p>
                            <p class="text-slate-500">{{ $batch->trainers->pluck('name')->implode(', ') ?: 'No trainer' }}</p>
                            <p class="mt-1 font-medium text-indigo-700">{{ $taken }}/{{ $batch->capacity ?? '∞' }} booked</p>
                        </a>
                    @empty
                        <p class="text-xs text-slate-400">No classes</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.admin>
