{{-- The staff member's profile picture, or their initials. Expects $member, $profile and $size (Tailwind size class). --}}
@php
    $initials = Str::upper(Str::substr($profile->first_name, 0, 1).Str::substr($profile->last_name, 0, 1));
@endphp

@if ($profile->photo_path)
    <img src="{{ route('gym.staff.photo', ['staff' => $member, 'v' => $profile->updated_at?->timestamp]) }}" alt="{{ $member->name }}" class="{{ $size }} shrink-0 rounded-full border border-slate-200 object-cover">
@else
    <span class="{{ $size }} flex shrink-0 items-center justify-center rounded-full bg-indigo-50 font-semibold text-indigo-600" aria-hidden="true">{{ $initials }}</span>
@endif
