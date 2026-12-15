{{-- The clicked day's appointments and the Schedule / Edit Appointment form, opened as a popup. --}}
@php
    use App\Support\AppointmentOptions;

    $values = [
        'branch_id' => $editing?->branch_id ?? $selectedBranch?->id ?? $branches->first()?->id,
        'status' => $editing?->status ?? 'open',
        'purpose' => $editing?->purpose,
        'comments' => $editing?->comments,
        'appointment_date' => ($editing?->appointment_date ?? $popupDay)->toDateString(),
        'start_time' => $editing ? substr($editing->start_time, 0, 5) : null,
        'end_time' => $editing ? substr($editing->end_time, 0, 5) : null,
        'customer_code' => $editing?->customer_code,
        'handled_by_id' => $editing?->handled_by_id,
        'room_no' => $editing?->room_no,
        'notify_client' => $editing?->notify_client ?? false,
    ];
    $handledBy = (string) old('handled_by_id', $values['handled_by_id']);
    $closeUrl = $url();
@endphp

<dialog id="appointment-dialog" data-open-on-load aria-labelledby="appointment-dialog-title" class="m-auto max-h-[92vh] w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
    <div class="flex max-h-[92vh] flex-col">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 id="appointment-dialog-title" class="text-base font-semibold text-slate-900">{{ $editing ? 'Edit Appointment' : 'Schedule Appointment' }}</h2>
                <p class="text-sm text-slate-500">{{ $popupDay->format('l, j F Y') }} · {{ $popupAppointments->count() }} {{ Str::plural('appointment', $popupAppointments->count()) }}</p>
            </div>
            <a href="{{ $closeUrl }}" class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                <x-admin.icon name="x" />
            </a>
        </div>

        <div class="flex-1 overflow-y-auto">
            {{-- The day's appointments --}}
            @if ($popupAppointments->isNotEmpty())
                <ul class="divide-y divide-slate-100 border-b border-slate-200 bg-slate-50/60">
                    @foreach ($popupAppointments as $item)
                        <li @class(['flex items-start gap-3 px-5 py-3', 'bg-indigo-50' => $editing?->is($item)])>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-900">{{ $item->time_range }}</p>
                                <p class="truncate text-sm text-slate-700">{{ $item->purpose_label }} · {{ $item->customer_label }}</p>
                                <p class="truncate text-xs text-slate-500">{{ collect([
                                    'With '.($item->handledBy?->name ?? '—'),
                                    $item->room_no ? 'Room '.$item->room_no : null,
                                    $selectedBranch ? null : $item->branch->name,
                                ])->filter()->implode(' · ') }}</p>
                                <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ AppointmentOptions::STATUS_CLASSES[$item->status] ?? '' }}">{{ AppointmentOptions::label('status', $item->status) }}</span>
                            </div>
                            <div class="flex shrink-0 gap-1">
                                <a href="{{ $url(['edit' => $item->id]) }}" class="rounded-md p-1.5 text-slate-500 hover:bg-white hover:text-indigo-600" aria-label="Edit appointment at {{ $item->time_range }}">
                                    <x-admin.icon name="pencil" class="size-4" />
                                </a>
                                <form method="POST" action="{{ route('gym.appointments.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" data-confirm="Delete the {{ $item->time_range }} appointment with {{ $item->customer_label }}?" class="rounded-md p-1.5 text-slate-500 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete appointment at {{ $item->time_range }}">
                                        <x-admin.icon name="trash" class="size-4" />
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- Schedule / edit form --}}
            <form method="POST" action="{{ $editing ? route('gym.appointments.update', $editing) : route('gym.appointments.store') }}" id="appointment-form" autocomplete="off" novalidate>
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif

                <div class="flex items-center justify-between px-5 pt-4">
                    <h3 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">{{ $editing ? 'Editing '.$editing->time_range : 'New appointment' }}</h3>
                    @if ($editing)
                        <a href="{{ $url(['day' => $popupDay->toDateString()]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">+ New instead</a>
                    @endif
                </div>

                @if ($errors->any())
                    <p class="mx-5 mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700" role="alert">
                        Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }}.
                    </p>
                @endif

                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    @if ($branches->count() > 1)
                        <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$values['branch_id']" :placeholder="null" required class="sm:col-span-2" />
                    @else
                        <input type="hidden" name="branch_id" value="{{ $values['branch_id'] }}">
                        <x-form.error name="branch_id" />
                    @endif

                    <x-form.select name="status" label="Status" :options="AppointmentOptions::for('status')" :value="$values['status']" :placeholder="null" required />
                    <x-form.select name="purpose" label="Purpose" :options="AppointmentOptions::for('purpose')" :value="$values['purpose']" placeholder="Select purpose" required />
                    <x-form.textarea name="comments" label="Comments" rows="2" :value="$values['comments']" required class="sm:col-span-2" />
                    <x-form.input name="appointment_date" label="Appointment Date" type="date" :value="$values['appointment_date']" required class="sm:col-span-2" />
                    <x-form.input name="start_time" label="Start Time" type="time" :value="$values['start_time']" required />
                    <x-form.input name="end_time" label="End Time" type="time" :value="$values['end_time']" required />

                    <div class="flex flex-col gap-2 sm:col-span-2">
                        <x-form.input name="customer_code" label="Customer Code" :value="$values['customer_code']" placeholder="e.g. M-01101 or ENQ-000042" maxlength="32" required class="uppercase" />
                        @include('gym.lookups.partials.buttons')
                    </div>

                    <x-form.field name="handled_by_id" label="Appointment With" required class="sm:col-span-2">
                        <select id="handled_by_id" name="handled_by_id" required @if ($errors->has('handled_by_id')) aria-invalid="true" @endif class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            <option value="">Select trainer or staff</option>
                            @foreach ($staffGroups as $groupLabel => $people)
                                @if ($people->isNotEmpty())
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach ($people as $person)
                                            <option value="{{ $person->id }}" @selected($handledBy === (string) $person->id)>{{ $person->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            @endforeach
                        </select>
                    </x-form.field>

                    <x-form.input name="room_no" label="Room No." :value="$values['room_no']" maxlength="32" />
                    @include('gym.membership-plans.partials.yes-no', ['name' => 'notify_client', 'label' => 'Notify To Client', 'values' => $values])
                </div>

                <div class="sticky bottom-0 flex justify-end gap-2 border-t border-slate-200 bg-white px-5 py-3">
                    <a href="{{ $closeUrl }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Close</a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                        {{ $editing ? 'Save changes' : 'Schedule Appointment' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</dialog>
