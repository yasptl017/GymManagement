@php
    use App\Support\EnquiryOptions;
    use App\Support\TrainerOptions;

    $formatTime = fn (string $time): string => \Illuminate\Support\Carbon::createFromFormat('H:i', $time)->format('g:i A');
    $detail = 'flex justify-between gap-4 py-2 text-sm';
    $experience = $profile->experience_years === null
        ? '—'
        : $profile->experience_years.' '.($profile->experience_years == 1 ? 'Year' : 'Years');
@endphp

<x-layouts.admin :title="$trainer->name" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.trainers.index') }}" class="hover:text-slate-700">My Trainers</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $trainer->name }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Trainer: {{ $trainer->name }}</h1>
                <span @class(['rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-700' => $profile->isActive(), 'bg-rose-50 text-rose-700' => ! $profile->isActive()])>{{ $profile->isActive() ? 'Active' : 'Inactive' }}</span>
            </div>
            <p class="mt-1 text-sm text-slate-500">{{ $profile->employee_type_label }} · {{ $profile->code }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($profile->isActive())
                <form method="POST" action="{{ route('gym.trainers.bulk') }}">
                    @csrf
                    <input type="hidden" name="ids[]" value="{{ $trainer->id }}">
                    @if ($openAttendance)
                        <button type="submit" name="action" value="check_out" class="inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-white px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-50">
                            <x-admin.icon name="logout" class="size-4" /> Check Out
                        </button>
                    @else
                        <button type="submit" name="action" value="check_in" class="inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-white px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-50">
                            <x-admin.icon name="clock" class="size-4" /> Check In
                        </button>
                    @endif
                </form>
            @endif
            <a href="{{ route('gym.trainers.edit', $trainer) }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500">
                <x-admin.icon name="pencil" class="size-4" /> Edit
            </a>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Profile card --}}
        <section class="flex flex-col items-center gap-4 rounded-xl border border-slate-200 bg-white p-6 text-center lg:items-stretch lg:text-left">
            <div class="flex justify-center">
                @include('gym.trainers.partials.avatar', ['size' => 'size-32 text-3xl'])
            </div>
            <div class="text-center">
                <h2 class="text-lg font-semibold text-slate-900">{{ $trainer->name }}</h2>
                @if ($openAttendance)
                    <p class="mt-1 inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> In the gym since {{ $openAttendance->checked_in_at->format('j M, g:i A') }}</p>
                @else
                    <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-rose-600"><x-admin.icon name="clock" class="size-4" /> Not in the gym</p>
                @endif
            </div>
            <ul class="flex flex-col gap-2 text-sm text-slate-600">
                <li class="flex items-start gap-2"><x-admin.icon name="phone" class="mt-0.5 size-4 shrink-0 text-slate-400" /> {{ $profile->phone }}</li>
                <li class="flex items-start gap-2 break-all"><x-admin.icon name="chat" class="mt-0.5 size-4 shrink-0 text-slate-400" /> {{ $trainer->email }}</li>
                <li class="flex items-start gap-2"><x-admin.icon name="building" class="mt-0.5 size-4 shrink-0 text-slate-400" /> {{ $profile->address ?: 'No address added' }}</li>
                <li class="flex items-start gap-2"><x-admin.icon name="calendar" class="mt-0.5 size-4 shrink-0 text-slate-400" /> Born {{ $profile->date_of_birth->format('F j, Y') }}</li>
            </ul>
            <button type="button" data-dialog-open="clients-dialog" class="inline-flex items-center justify-center gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-sm font-medium text-sky-700 hover:bg-sky-100">
                <x-admin.icon name="users" class="size-4" /> Clients List ({{ $clients->count() }})
            </button>
        </section>

        <div class="flex flex-col gap-6 lg:col-span-2">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                {{-- Trainer details --}}
                <section class="rounded-xl border border-slate-200 bg-white">
                    <h2 class="border-b border-slate-200 px-5 py-3 text-base font-semibold text-slate-900">Trainer Details</h2>
                    <dl class="divide-y divide-slate-100 px-5">
                        <div class="{{ $detail }}"><dt class="text-slate-500">Date of Birth</dt><dd class="text-slate-900">{{ $profile->date_of_birth->format('F j, Y') }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Age</dt><dd class="text-slate-900">{{ $profile->date_of_birth->age }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Gender</dt><dd class="text-slate-900">{{ EnquiryOptions::label('gender', $profile->gender) }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Experience</dt><dd class="text-slate-900">{{ $experience }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Branch</dt><dd class="text-slate-900">{{ $profile->branch?->name ?? '—' }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Service Type</dt><dd class="text-slate-900">{{ TrainerOptions::label('service_type', $profile->service_type) }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Client Limit</dt><dd class="text-slate-900">{{ $profile->client_limit ?? 'No limit' }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Shown in App</dt><dd class="text-slate-900">{{ $profile->show_in_app ? 'Yes' : 'No' }}</dd></div>
                        <div class="{{ $detail }}"><dt class="text-slate-500">Status</dt><dd class="text-slate-900">{{ $openAttendance ? 'Checked in' : 'Checked out' }}</dd></div>
                    </dl>
                </section>

                <div class="flex flex-col gap-6">
                    {{-- Emergency contact --}}
                    <section class="rounded-xl border border-slate-200 bg-white">
                        <h2 class="border-b border-slate-200 px-5 py-3 text-base font-semibold text-slate-900">Emergency Contact Details</h2>
                        <dl class="px-5">
                            <div class="{{ $detail }}"><dt class="text-slate-500">Mobile Number</dt><dd class="text-slate-900">{{ $profile->emergency_phone ?? '—' }}</dd></div>
                        </dl>
                    </section>

                    {{-- Services --}}
                    <section class="rounded-xl border border-slate-200 bg-white">
                        <h2 class="border-b border-slate-200 px-5 py-3 text-base font-semibold text-slate-900">Trainer Services</h2>
                        <div class="flex flex-wrap gap-1.5 px-5 py-3">
                            @foreach ($profile->categories as $category)
                                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">{{ TrainerOptions::categories()[$category] ?? $category }}</span>
                            @endforeach
                        </div>
                    </section>
                </div>
            </div>

            {{-- Working days --}}
            <section class="rounded-xl border border-slate-200 bg-white">
                <h2 class="border-b border-slate-200 px-5 py-3 text-base font-semibold text-slate-900">Working Days</h2>
                <dl class="divide-y divide-slate-100 px-5">
                    @foreach (TrainerOptions::for('day') as $day => $dayLabel)
                        @php($shifts = $profile->working_hours[$day] ?? [])
                        <div class="{{ $detail }}">
                            <dt class="text-slate-500">{{ $dayLabel }}</dt>
                            <dd @class(['text-right', 'text-slate-900' => $shifts, 'text-slate-400' => ! $shifts])>
                                {{ $shifts ? collect($shifts)->map(fn (array $shift): string => $formatTime($shift['from']).' – '.$formatTime($shift['to']))->implode(', ') : 'Off' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- Coach App settings --}}
            <section class="rounded-xl border border-slate-200 bg-white">
                <h2 class="border-b border-slate-200 px-5 py-3 text-base font-semibold text-slate-900">Coach App Settings</h2>
                <dl class="grid grid-cols-1 gap-x-6 px-5 py-2 sm:grid-cols-2">
                    @foreach (TrainerOptions::APP_PERMISSIONS as $permission => $setting)
                        <div class="{{ $detail }} border-b border-slate-100">
                            <dt class="text-slate-500">{{ $setting['label'] }}</dt>
                            <dd @class(['font-medium', 'text-emerald-700' => $profile->allows($permission), 'text-slate-400' => ! $profile->allows($permission)])>{{ $profile->allows($permission) ? 'Yes' : 'No' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>

    {{-- Attendance --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <form id="attendance-form" method="POST" action="{{ route('gym.trainers.attendances.destroy', $trainer) }}" class="flex flex-wrap items-center gap-2 border-b border-slate-200 px-5 py-3">
            @csrf
            @method('DELETE')
            <h2 class="mr-auto text-base font-semibold text-slate-900">Daily Trainer Attendance</h2>
            <span class="rounded-lg border border-sky-200 px-2.5 py-1 text-xs font-medium text-sky-700">Total: {{ $attendances->total() }}</span>
            <span @class(['rounded-lg border px-2.5 py-1 text-xs font-medium', 'border-rose-200 text-rose-600' => $missedCheckOuts > 0, 'border-slate-200 text-slate-500' => $missedCheckOuts === 0])>Missed CheckOut: {{ $missedCheckOuts }}</span>
            <button type="submit" data-requires-selection disabled data-confirm="Delete the selected attendance records?" class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-sm font-medium text-rose-600 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">Delete Attendance</button>
        </form>

        @if ($attendances->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-slate-500">No attendance recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-medium tracking-wide text-slate-500 uppercase">
                        <tr>
                            <th scope="col" class="w-10 px-5 py-3">
                                <label class="sr-only" for="select-all">Select all</label>
                                <input id="select-all" type="checkbox" data-select-all class="size-4 rounded border-slate-300 accent-indigo-600">
                            </th>
                            <th scope="col" class="px-3 py-3">Checked In At</th>
                            <th scope="col" class="px-3 py-3">Checked Out At</th>
                            <th scope="col" class="px-3 py-3">Duration</th>
                            <th scope="col" class="px-3 py-3">Fitness Center</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($attendances as $attendance)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-2.5">
                                    <label class="sr-only" for="attendance-{{ $attendance->id }}">Select visit on {{ $attendance->checked_in_at->format('j M Y') }}</label>
                                    <input id="attendance-{{ $attendance->id }}" type="checkbox" name="ids[]" value="{{ $attendance->id }}" form="attendance-form" data-select-row class="size-4 rounded border-slate-300 accent-indigo-600">
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-slate-700">{{ $attendance->checked_in_at->format('M j, Y, g:i A') }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    @if ($attendance->checked_out_at)
                                        <span class="text-slate-700">{{ $attendance->checked_out_at->format('M j, Y, g:i A') }}</span>
                                    @elseif ($attendance->checked_in_at->isToday())
                                        <span class="font-medium text-emerald-700">In the gym</span>
                                    @else
                                        <span class="font-medium text-rose-600">Missed check out</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $attendance->checked_out_at ? $attendance->checked_in_at->diff($attendance->checked_out_at)->forHumans(['short' => true, 'parts' => 2]) : '—' }}</td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $attendance->branch?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($attendances->hasPages())
                <div class="border-t border-slate-200 px-5 py-3">
                    {{ $attendances->links() }}
                </div>
            @endif
        @endif
    </section>

    {{-- Clients --}}
    <dialog id="clients-dialog" aria-labelledby="clients-title" class="m-auto w-full max-w-lg rounded-xl border border-slate-200 p-0 shadow-xl backdrop:bg-slate-900/40">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 id="clients-title" class="text-base font-semibold text-slate-900">Clients List</h2>
            <button type="button" data-dialog-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close">
                <x-admin.icon name="x" class="size-5" />
            </button>
        </div>
        <div class="max-h-96 overflow-y-auto">
            @if ($clients->isEmpty())
                <p class="px-5 py-10 text-center text-sm font-medium text-rose-600">No personal clients registered yet.</p>
                <p class="-mt-8 px-5 pb-8 text-center text-xs text-slate-500">Members appear here while they have an active subscription to a plan this trainer is assigned to.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($clients as $client)
                        <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm">
                            <span class="font-medium text-slate-900">{{ $client->customer_name }}</span>
                            <span class="text-xs text-slate-500">{{ $client->code }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="flex justify-end border-t border-slate-200 px-5 py-3">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</button>
        </div>
    </dialog>
</x-layouts.admin>
