{{--
    SMS, app notification and email composers for the selected rows ([data-select-row], or their data-client-id),
    opened with data-dialog-open="sms-dialog" / "notification-dialog" / "email-dialog".
--}}
@php
    $messagingGym = app(\App\Support\BranchContext::class)->gym();
    $smsReady = $messagingGym !== null && \App\Support\MessageCenter::smsConfigured($messagingGym);
    $field = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none';
@endphp

@foreach (['sms' => ['sms-dialog', 'Send SMS', 'SMS Body', 'SMS reaches only numbers that are not on DND. The text must match your approved DLT template.', 1000], 'notification' => ['notification-dialog', 'Send Notification', 'Notification Body', 'Clients see the notification only once they install your app.', 160], 'email' => ['email-dialog', 'Send Email', 'Email Body', 'Only clients with an email address receive it.', 5000]] as $channel => [$dialogId, $dialogTitle, $bodyLabel, $dialogHint, $maxLength])
    <dialog id="{{ $dialogId }}" class="m-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
        <form method="POST" action="{{ route('gym.client-messages.store') }}" data-selection-form>
            @csrf
            <input type="hidden" name="channel" value="{{ $channel }}">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-900">{{ $dialogTitle }}</h2>
                <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                    <x-admin.icon name="x" />
                </button>
            </div>
            <div class="flex flex-col gap-4 p-5">
                @if ($channel === 'sms' && ! $smsReady)
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">Save your MSG91 key in <a href="{{ route('gym.sms.settings') }}" class="font-medium underline">SMS Settings</a> before sending SMS.</p>
                @endif
                @if ($channel === 'notification' || $channel === 'email')
                    <div class="flex flex-col gap-1.5">
                        <label for="{{ $channel }}_title" class="text-sm font-medium text-slate-700">{{ $channel === 'email' ? 'Email Subject' : 'Notification title' }} <span class="text-rose-500">*</span></label>
                        <input id="{{ $channel }}_title" name="title" type="text" maxlength="100" required class="{{ $field }}" placeholder="Short and clear">
                    </div>
                @else
                    <div class="flex flex-col gap-1.5">
                        <label for="sms_template_id" class="text-sm font-medium text-slate-700">MSG91 Template ID <span class="text-rose-500">*</span></label>
                        <input id="sms_template_id" name="template_id" type="text" maxlength="40" required pattern="[A-Za-z0-9]+" class="{{ $field }}">
                    </div>
                @endif
                <div class="flex flex-col gap-1.5">
                    <label for="{{ $dialogId }}-body" class="text-sm font-medium text-slate-700">{{ $bodyLabel }} <span class="text-rose-500">*</span></label>
                    <textarea id="{{ $dialogId }}-body" name="message" rows="4" maxlength="{{ $maxLength }}" required class="{{ $field }}"></textarea>
                    <p class="text-xs text-slate-500">{{ $dialogHint }} Up to {{ $maxLength }} characters.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
                <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
                <button type="submit" @disabled($channel === 'sms' && ! $smsReady) class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">{{ $dialogTitle }}</button>
            </div>
        </form>
    </dialog>
@endforeach
