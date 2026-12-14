{{-- Quick follow-up dialog, opened by [data-follow-up-for]. Needs $employeeOptions and $currentUserId. --}}
@php
    $followUpDefaults = [
        'followup_type' => 'enquiry',
        'followup_assigned_to_id' => $currentUserId,
        'followup_response' => 'follow_up_again',
        'followup_contact_type' => 'phone',
    ];
    $reopenFollowUpFor = $errors->any() ? old('followup_enquiry_id') : null;
@endphp

<dialog
    id="follow-up-dialog"
    @if ($reopenFollowUpFor) data-open-on-load @endif
    class="m-auto w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm"
>
    <form method="POST" action="{{ $reopenFollowUpFor ? route('gym.enquiries.follow-ups.store', $reopenFollowUpFor) : '#' }}" novalidate>
        @csrf
        <input type="hidden" name="followup_enquiry_id" value="{{ $reopenFollowUpFor }}">
        <input type="hidden" name="followup_enquiry_name" value="{{ $reopenFollowUpFor ? old('followup_enquiry_name') : '' }}">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Schedule Follow Up</h2>
                <p class="text-sm text-slate-500" data-follow-up-title>{{ $reopenFollowUpFor ? old('followup_enquiry_name') : '' }}</p>
            </div>
            <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                <x-admin.icon name="x" />
            </button>
        </div>
        <div class="grid max-h-[65vh] grid-cols-1 gap-4 overflow-y-auto p-5 sm:grid-cols-2 xl:grid-cols-3">
            @include('gym.enquiries.partials.follow-up-fields', [
                'typeOptions' => \App\Support\EnquiryOptions::for('followup_type'),
                'values' => $followUpDefaults,
            ])
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Confirm</button>
        </div>
    </form>
</dialog>
