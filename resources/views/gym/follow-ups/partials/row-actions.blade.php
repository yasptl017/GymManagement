@php
    /** @var \App\Models\Enquiry $enquiry */
    $iconButton = 'inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-700';
@endphp

<div class="flex items-center gap-1.5 xl:justify-end">
    <button type="button" data-follow-up-for="{{ route('gym.enquiries.follow-ups.store', $enquiry) }}" data-follow-up-id="{{ $enquiry->id }}" data-follow-up-name="{{ $enquiry->customer_name }}" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold whitespace-nowrap text-white hover:bg-indigo-500">
        <x-admin.icon name="phone" class="size-3.5" /> Respond
    </button>
    @if ($enquiry->whatsapp_url)
        <a href="{{ $enquiry->whatsapp_url }}" target="_blank" rel="noopener" class="{{ $iconButton }} text-emerald-600 hover:text-emerald-700" title="Send WhatsApp">
            <x-admin.icon name="chat" class="size-4" />
            <span class="sr-only">Send WhatsApp to {{ $enquiry->customer_name }}</span>
        </a>
        <button type="button" data-whatsapp-open data-whatsapp-id="{{ $enquiry->id }}" data-whatsapp-name="{{ $enquiry->customer_name }}" class="{{ $iconButton }} text-emerald-600 hover:text-emerald-700" title="WhatsApp Template">
            <x-admin.icon name="document" class="size-4" />
            <span class="sr-only">WhatsApp template to {{ $enquiry->customer_name }}</span>
        </button>
    @endif
    <a href="{{ route('gym.enquiries.follow-ups.index', $enquiry) }}" class="{{ $iconButton }}" title="Follow up history">
        <x-admin.icon name="clock" class="size-4" />
        <span class="sr-only">Follow up history of {{ $enquiry->customer_name }}</span>
    </a>
</div>
