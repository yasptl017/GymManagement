@php
    use App\Enums\UserRole;
    use App\Models\Appointment;
    use App\Support\AppointmentOptions;
    use Illuminate\Support\Carbon;

    $url = fn (array $changes = []): string => route('gym.appointments.index', array_filter([...$state, ...$changes], fn ($value) => $value !== null && $value !== ''));
    $dayUrl = fn (Carbon $day): string => $url(['day' => $day->toDateString()]);
    $step = ['month' => 'month', 'week' => 'week', 'day' => 'day', 'list' => 'month'][$view];
    $navigate = fn (int $direction): string => $url([
        'date' => ($step === 'month' ? $date->copy()->addMonthsNoOverflow($direction) : $date->copy()->add($step, $direction))->toDateString(),
        'from' => null,
        'to' => null,
    ]);
    $title = match ($view) {
        'month' => $date->format('F Y'),
        'week' => $rangeStart->isSameMonth($rangeEnd)
            ? $rangeStart->format('M j').' – '.$rangeEnd->format('j, Y')
            : $rangeStart->format('M j').' – '.$rangeEnd->format('M j, Y'),
        'day' => $date->format('F j, Y'),
        'list' => $rangeStart->isSameDay($rangeEnd) ? $rangeStart->format('F j, Y') : $rangeStart->format('M j, Y').' – '.$rangeEnd->format('M j, Y'),
    };
    $staffGroups = [
        'Owner & Staff' => $employees->reject(fn ($user) => $user->hasRole(UserRole::Trainer)),
        'Trainers' => $employees->filter(fn ($user) => $user->hasRole(UserRole::Trainer)),
    ];
    $selectClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
    $toolButton = 'inline-flex items-center justify-center border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50';
    $dayItems = fn (Carbon $day) => $appointmentsByDate->get($day->toDateString(), collect());
@endphp

<x-layouts.admin title="Appointments" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Appointments</span>
            </nav>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Schedule Appointments</h1>
            <p class="mt-1 text-sm text-slate-500">Click a day to see its appointments and schedule a new one{{ $selectedBranch ? ' at '.$selectedBranch->name : '' }}.</p>
        </div>
    </x-slot:header>

    <section class="rounded-xl border border-slate-200 bg-white">
        {{-- Filters --}}
        <form method="GET" action="{{ route('gym.appointments.index') }}" class="grid grid-cols-1 gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-[repeat(3,minmax(0,1fr))_auto_auto] lg:items-end">
            @if ($view !== 'month' && $view !== 'list')
                <input type="hidden" name="view" value="{{ $view }}">
            @endif
            @unless ($date->isToday())
                <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            @endunless

            <label class="flex flex-col gap-1 text-xs font-medium text-slate-500">
                Staff
                <select name="staff" class="{{ $selectClass }}">
                    <option value="">All Staff</option>
                    @foreach ($staffGroups as $groupLabel => $people)
                        @if ($people->isNotEmpty())
                            <optgroup label="{{ $groupLabel }}">
                                @foreach ($people as $person)
                                    <option value="{{ $person->id }}" @selected($filters['staff'] === $person->id)>{{ $person->name }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-xs font-medium text-slate-500">
                Purpose
                <select name="purpose" class="{{ $selectClass }}">
                    <option value="">All Purpose</option>
                    @foreach (AppointmentOptions::for('purpose') as $value => $label)
                        <option value="{{ $value }}" @selected($filters['purpose'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-xs font-medium text-slate-500">
                Status
                <select name="status" class="{{ $selectClass }}">
                    <option value="">All Status</option>
                    @foreach (AppointmentOptions::for('status') as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <fieldset class="flex flex-col gap-1">
                <legend class="mb-1 text-xs font-medium text-slate-500">Date range</legend>
                <div class="flex items-center gap-1.5">
                    <x-admin.icon name="calendar" class="size-4 shrink-0 text-slate-400" />
                    <input type="date" name="from" value="{{ $state['from'] ?? '' }}" aria-label="From" class="{{ $selectClass }} lg:w-36">
                    <span class="text-slate-400">–</span>
                    <input type="date" name="to" value="{{ $state['to'] ?? '' }}" aria-label="To" class="{{ $selectClass }} lg:w-36">
                </div>
            </fieldset>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Submit</button>
                @if (array_filter($filters) || isset($state['from']))
                    <a href="{{ route('gym.appointments.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </form>

        {{-- Toolbar --}}
        <div class="grid grid-cols-2 items-center gap-3 px-4 py-3 md:grid-cols-[1fr_auto_1fr]">
            <div class="flex items-center gap-2">
                <div class="inline-flex">
                    <a href="{{ $navigate(-1) }}" class="{{ $toolButton }} rounded-l-lg" aria-label="Previous {{ $step }}"><x-admin.icon name="chevron-right" class="size-4 rotate-180" /></a>
                    <a href="{{ $navigate(1) }}" class="{{ $toolButton }} -ml-px rounded-r-lg" aria-label="Next {{ $step }}"><x-admin.icon name="chevron-right" class="size-4" /></a>
                </div>
                <a href="{{ $url(['date' => null, 'from' => null, 'to' => null]) }}" @class([$toolButton, 'rounded-lg', 'pointer-events-none opacity-50' => $date->isToday() && ! isset($state['from'])])>today</a>
            </div>
            <h2 class="order-first col-span-2 text-center text-xl font-semibold text-slate-900 md:order-none md:col-span-1">{{ $title }}</h2>
            <div class="flex justify-end">
                <div class="inline-flex" role="group" aria-label="Calendar view">
                    @foreach (['month', 'week', 'day', 'list'] as $index => $option)
                        <a
                            href="{{ $url(['view' => $option === 'month' ? null : $option, 'from' => null, 'to' => null]) }}"
                            @if ($view === $option) aria-current="page" @endif
                            @class([
                                $toolButton,
                                '-ml-px' => $index > 0,
                                'rounded-l-lg' => $index === 0,
                                'rounded-r-lg' => $index === 3,
                                'bg-slate-100! text-slate-900 shadow-inner' => $view === $option,
                            ])
                        >{{ $option }}</a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Month --}}
        @if ($view === 'month')
            <div class="border-t border-slate-200">
                <div class="grid grid-cols-7 border-b border-slate-200 text-center text-xs font-semibold text-slate-600">
                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
                        <div class="py-2">{{ $weekday }}</div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7">
                    @foreach ($days as $day)
                        @php
                            $items = $dayItems($day);
                            $inMonth = $day->isSameMonth($date);
                        @endphp
                        <div @class([
                            'relative flex min-h-16 flex-col gap-1 border-r border-b border-slate-100 p-1.5 sm:min-h-28 [&:nth-child(7n)]:border-r-0',
                            'bg-amber-50' => $day->isToday(),
                            'bg-indigo-50/60' => ! $day->isToday() && $items->isNotEmpty(),
                            'ring-2 ring-indigo-500 ring-inset' => $popupDay?->isSameDay($day),
                        ])>
                            <a
                                href="{{ $dayUrl($day) }}"
                                aria-label="{{ $day->format('l, j F Y') }}{{ $items->isNotEmpty() ? ', '.$items->count().' '.Str::plural('appointment', $items->count()) : '' }}"
                                class="flex items-center justify-between after:absolute after:inset-0 after:content-['']"
                            >
                                @if ($items->isNotEmpty())
                                    <span class="rounded-full bg-indigo-600 px-1.5 text-[10px] font-semibold text-white">{{ $items->count() }}</span>
                                @else
                                    <span></span>
                                @endif
                                <span @class(['text-xs font-medium', 'text-slate-900' => $inMonth, 'text-slate-400' => ! $inMonth])>{{ $day->day }}</span>
                            </a>
                            <div class="hidden flex-col gap-0.5 sm:flex">
                                @foreach ($items->take(3) as $appointment)
                                    @include('gym.appointments.partials.event', ['appointment' => $appointment, 'compact' => true])
                                @endforeach
                                @if ($items->count() > 3)
                                    <span class="px-1 text-[11px] font-medium text-indigo-700">+{{ $items->count() - 3 }} more</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        {{-- Week --}}
        @elseif ($view === 'week')
            <div class="grid grid-cols-1 border-t border-slate-200 sm:grid-cols-7">
                @foreach ($days as $day)
                    @php($items = $dayItems($day))
                    <div @class(['flex min-h-40 flex-col border-b border-slate-100 sm:border-r sm:border-b-0 sm:last:border-r-0', 'bg-amber-50' => $day->isToday()])>
                        <a href="{{ $dayUrl($day) }}" class="border-b border-slate-100 px-2 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50" aria-label="{{ $day->format('l, j F Y') }}">
                            {{ $day->format('D n/j') }}
                        </a>
                        <div class="flex flex-1 flex-col gap-1 p-1.5">
                            @forelse ($items as $appointment)
                                @include('gym.appointments.partials.event', ['appointment' => $appointment])
                            @empty
                                <a href="{{ $dayUrl($day) }}" class="flex-1 rounded text-center text-[11px] text-slate-300 hover:bg-slate-50" aria-hidden="true" tabindex="-1">&nbsp;</a>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>

        {{-- Day --}}
        @elseif ($view === 'day')
            @php($items = $dayItems($date))
            <div @class(['border-t border-slate-200', 'bg-amber-50/40' => $date->isToday()])>
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-2">
                    <p class="text-sm font-semibold text-slate-700">{{ $date->format('l') }}</p>
                    <a href="{{ $dayUrl($date) }}" class="inline-flex items-center gap-1 text-sm font-medium text-indigo-600 hover:text-indigo-500"><x-admin.icon name="plus" class="size-4" /> Schedule appointment</a>
                </div>
                @forelse ($items as $appointment)
                    <a href="{{ $url(['edit' => $appointment->id]) }}" class="flex items-center gap-4 border-b border-slate-100 px-4 py-3 hover:bg-slate-50">
                        <span class="w-40 shrink-0 text-sm font-medium text-slate-700">{{ $appointment->time_range }}</span>
                        <span class="size-2.5 shrink-0 rounded-full ring-2 {{ AppointmentOptions::STATUS_CLASSES[$appointment->status] ?? '' }}"></span>
                        <span class="min-w-0 flex-1 truncate text-sm text-slate-900">{{ $appointment->purpose_label }} · {{ $appointment->customer_label }}</span>
                        <span class="hidden text-xs text-slate-500 sm:inline">{{ $appointment->handledBy?->name }}</span>
                    </a>
                @empty
                    <p class="px-4 py-12 text-center text-sm text-slate-500">No appointments on this day.</p>
                @endforelse
            </div>

        {{-- List --}}
        @else
            <div class="border-t border-slate-200">
                @forelse ($appointmentsByDate as $dateKey => $items)
                    @php($listDay = Carbon::parse($dateKey))
                    <a href="{{ $dayUrl($listDay) }}" class="flex justify-between bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-200">
                        <span>{{ $listDay->format('l') }}</span>
                        <span>{{ $listDay->format('F j, Y') }}</span>
                    </a>
                    @foreach ($items as $appointment)
                        <a href="{{ $url(['edit' => $appointment->id]) }}" class="flex items-center gap-4 border-b border-slate-100 px-4 py-2.5 hover:bg-slate-50">
                            <span class="w-40 shrink-0 text-sm text-slate-600">{{ $appointment->time_range }}</span>
                            <span class="size-2.5 shrink-0 rounded-full ring-2 {{ AppointmentOptions::STATUS_CLASSES[$appointment->status] ?? '' }}"></span>
                            <span class="min-w-0 flex-1 truncate text-sm text-slate-900">{{ $appointment->purpose_label }} · {{ $appointment->customer_label }}</span>
                            <span class="hidden text-xs text-slate-500 sm:inline">{{ AppointmentOptions::label('status', $appointment->status) }}</span>
                        </a>
                    @endforeach
                @empty
                    <p class="px-4 py-12 text-center text-sm text-slate-500">No appointments to display.</p>
                @endforelse
            </div>
        @endif
    </section>

    {{-- Day popup: the day's appointments and the schedule / edit form --}}
    @if ($popupDay)
        @include('gym.appointments.partials.day-dialog')
    @endif

    @include('gym.lookups.partials.dialog')
</x-layouts.admin>
