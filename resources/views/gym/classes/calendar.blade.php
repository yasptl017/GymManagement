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
                        @php($dialogId = 'class-'.$batch->id.'-'.$day->format('Ymd'))
                        @php($classBookings = $bookings[$batch->id.'|'.$day->toDateString()] ?? collect())
                        <button type="button" data-dialog-open="{{ $dialogId }}" class="rounded-lg border border-slate-200 bg-white p-2 text-left text-xs shadow-xs hover:border-indigo-300">
                            <p class="font-semibold text-slate-900">{{ $batch->name }}</p>
                            <p class="text-slate-500">{{ $batch->time_label }}</p>
                            <p class="text-slate-500">{{ $batch->trainers->pluck('name')->implode(', ') ?: 'No trainer' }}</p>
                            <p class="mt-1 font-medium text-indigo-700">{{ $taken }}/{{ $batch->capacity ?? '∞' }} booked</p>
                        </button>
                        <dialog id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title" class="m-auto w-full max-w-lg rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
                            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                                <h2 id="{{ $dialogId }}-title" class="text-base font-semibold text-slate-900">Class Details · {{ $day->format('D, j M') }}</h2>
                                <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close"><x-admin.icon name="x" class="size-5" /></button>
                            </div>
                            <div class="flex flex-col gap-4 p-5 text-sm">
                                <dl class="grid grid-cols-2 gap-x-4 gap-y-2">
                                    <dt class="text-slate-500">Class Name</dt><dd class="font-medium text-slate-900">{{ $batch->name }}</dd>
                                    <dt class="text-slate-500">Time</dt><dd class="text-slate-900">{{ $batch->time_label }}</dd>
                                    <dt class="text-slate-500">Trainer</dt><dd class="text-slate-900">{{ $batch->trainers->pluck('name')->implode(', ') ?: '—' }}</dd>
                                    <dt class="text-slate-500">Total Booked</dt><dd class="tabular-nums text-slate-900">{{ $taken }}</dd>
                                    <dt class="text-slate-500">Slot Remaining</dt><dd class="tabular-nums text-slate-900">{{ $batch->capacity === null ? '∞' : max(0, $batch->capacity - $taken) }}</dd>
                                    <dt class="text-slate-500">Total Capacity</dt><dd class="tabular-nums text-slate-900">{{ $batch->capacity ?? '∞' }}</dd>
                                    <dt class="text-slate-500">Total Enrolled</dt><dd class="tabular-nums text-slate-900">{{ $enrolled[$batch->id] ?? 0 }}</dd>
                                    @if ($batch->info)
                                        <dt class="text-slate-500">Basic Info</dt><dd class="text-slate-900">{{ $batch->info }}</dd>
                                    @endif
                                </dl>

                                <form method="POST" action="{{ route('gym.classes.bookings.bulk') }}" class="flex flex-col gap-2">
                                    @csrf
                                    <input type="hidden" name="action" value="delete">
                                    <p class="font-medium text-slate-900">Customers</p>
                                    @forelse ($classBookings as $classBooking)
                                        <label class="flex items-center gap-2 text-slate-700"><input type="checkbox" name="ids[]" value="{{ $classBooking->id }}" class="size-4 rounded border-slate-300 accent-indigo-600"> {{ $classBooking->member?->customer_name ?? 'Former client' }} <span class="text-xs text-slate-500">{{ $classBooking->member?->code }}</span></label>
                                    @empty
                                        <p class="text-slate-500">No customers booked yet.</p>
                                    @endforelse
                                    @if ($classBookings->isNotEmpty())
                                        <button type="submit" data-confirm="Remove the ticked customers from this class?" class="self-start rounded-lg border border-rose-200 px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50">Remove Members</button>
                                    @endif
                                </form>

                                <form method="POST" action="{{ route('gym.classes.bookings.store') }}" class="flex items-end gap-2">
                                    @csrf
                                    <input type="hidden" name="from_calendar" value="1">
                                    <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                                    <input type="hidden" name="class_date" value="{{ $day->toDateString() }}">
                                    <div class="flex flex-1 flex-col gap-1">
                                        <label for="{{ $dialogId }}-code" class="font-medium text-slate-700">Customers Code</label>
                                        <input id="{{ $dialogId }}-code" name="member_code" type="text" maxlength="32" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                                    </div>
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add Customer</button>
                                </form>
                                @include('gym.lookups.partials.buttons', ['membersOnly' => true])
                            </div>
                            <div class="flex justify-between gap-2 border-t border-slate-200 px-5 py-3">
                                <a href="{{ route('gym.classes.bookings.index', ['date' => $day->toDateString(), 'batch' => $batch->id]) }}" class="py-2 text-sm font-medium text-indigo-600 hover:underline">Open class bookings</a>
                                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</button>
                            </div>
                        </dialog>
                    @empty
                        <p class="text-xs text-slate-400">No classes</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>

    @include('gym.lookups.partials.dialog')
</x-layouts.admin>
