{{--
    WhatsApp composer, opened by [data-whatsapp-open] (selected rows) or [data-whatsapp-open][data-whatsapp-id] (one enquiry).
    It posts "message", plus "enquiry_id" for one enquiry or the selected rows' "ids[]". Without a linked WhatsApp number,
    a single client's message opens in WhatsApp instead.
--}}
@php
    $whatsappLinked = ($messagingGym = app(\App\Support\BranchContext::class)->gym()) !== null && \App\Support\MessageCenter::whatsappConnected($messagingGym);
@endphp
<dialog id="whatsapp-dialog" class="m-auto w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/40 backdrop:backdrop-blur-sm">
    <form method="POST" action="{{ route('gym.client-messages.store') }}" data-whatsapp-form data-selection-form data-whatsapp-linked="{{ $whatsappLinked ? '1' : '0' }}">
        @csrf
        <input type="hidden" name="channel" value="whatsapp">
        <input type="hidden" name="enquiry_id" value="">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <x-admin.icon name="chat" class="size-5" />
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Send Customized WhatsApp</h2>
                    <p class="text-sm text-slate-500">To <span data-whatsapp-recipients>the selected enquiries</span></p>
                </div>
            </div>
            <button type="button" data-dialog-close class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Close">
                <x-admin.icon name="x" />
            </button>
        </div>

        <div class="flex flex-col gap-4 p-5">
            <div class="flex flex-col gap-1.5">
                <label for="whatsapp_template" class="text-sm font-medium text-slate-700">Template</label>
                <select id="whatsapp_template" data-fills="whatsapp_message" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                    <option value="">Choose a template to fill the message...</option>
                    @foreach (\App\Support\EnquiryOptions::WHATSAPP_TEMPLATES as $templateName => $templateMessage)
                        <option value="{{ $templateMessage }}">{{ $templateName }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="whatsapp_message" class="text-sm font-medium text-slate-700">Message <span class="text-rose-500">*</span></label>
                <textarea id="whatsapp_message" name="message" rows="5" maxlength="1000" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="Type your message"></textarea>
                <p class="text-xs text-slate-500">Use <code class="rounded bg-slate-100 px-1">{name}</code> for the customer's name and <code class="rounded bg-slate-100 px-1">{gym}</code> for your gym's name.</p>
            </div>

            @unless ($whatsappLinked)
                <p data-whatsapp-notice hidden role="status" class="flex items-start gap-2 rounded-lg bg-amber-50 px-3 py-2.5 text-sm text-amber-800">
                    <x-admin.icon name="clock" class="mt-0.5 size-4 shrink-0" />
                    <span>No WhatsApp number is linked, so the message opens in WhatsApp for one client at a time. Link a number in the <a href="{{ route('gym.whatsapp-gateway.manager') }}" class="font-medium underline">QR Manager</a> to message several clients at once.</span>
                </p>
            @endunless
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-3">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cancel</button>
            <button type="submit" data-whatsapp-send class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                <x-admin.icon name="chat" class="size-4" /> Send WhatsApp
            </button>
        </div>
    </form>
</dialog>
