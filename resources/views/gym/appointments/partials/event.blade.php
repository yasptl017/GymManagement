{{-- One appointment on the calendar. Expects $appointment, $url and optional $compact. --}}
@php
    use App\Models\Appointment;
    use App\Support\AppointmentOptions;
@endphp
<a
    href="{{ $url(['edit' => $appointment->id]) }}"
    title="{{ $appointment->time_range }} · {{ $appointment->purpose_label }} · {{ $appointment->customer_label }}"
    class="relative z-10 block truncate rounded px-1.5 py-0.5 text-[11px] leading-tight ring-1 hover:brightness-95 {{ AppointmentOptions::STATUS_CLASSES[$appointment->status] ?? '' }}"
>
    <span class="font-semibold">{{ Appointment::formatTime($appointment->start_time) }}</span>
    {{ ($compact ?? false) ? $appointment->purpose_label : $appointment->purpose_label.' · '.$appointment->customer_label }}
</a>
