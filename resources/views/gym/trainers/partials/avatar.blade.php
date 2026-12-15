{{-- The trainer's profile picture, or their initials. Expects $trainer, $profile and $size (Tailwind size class). --}}
@php
    $initials = Str::upper(Str::substr($profile->first_name, 0, 1).Str::substr($profile->last_name, 0, 1));
@endphp

@if ($profile->photo_path)
    <img src="{{ route('gym.trainers.photo', ['trainer' => $trainer, 'v' => $profile->updated_at?->timestamp]) }}" alt="{{ $trainer->name }}" class="{{ $size }} shrink-0 rounded-full border border-slate-200 object-cover">
@else
    <span class="{{ $size }} flex shrink-0 items-center justify-center rounded-full bg-indigo-50 font-semibold text-indigo-600" aria-hidden="true">{{ $initials }}</span>
@endif
