@php
    use App\Support\EnquiryOptions;

    /** @var \App\Models\Enquiry $enquiry */
    $itemClass = 'flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-100';
@endphp

<div class="relative inline-block text-left" data-dropdown>
    <button type="button" data-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
        Actions <x-admin.icon name="chevron-down" class="size-3.5" />
    </button>

    <div data-dropdown-menu data-dropdown-fixed class="z-50 hidden w-60 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg">
        <button type="button" class="{{ $itemClass }}" data-follow-up-for="{{ route('gym.enquiries.follow-ups.store', $enquiry) }}" data-follow-up-id="{{ $enquiry->id }}" data-follow-up-name="{{ $enquiry->customer_name }}">
            <x-admin.icon name="clock" class="size-4 text-slate-400" /> Add Follow up
        </button>

        <form method="POST" action="{{ route('gym.enquiries.stage', $enquiry) }}">
            @csrf
            @method('PATCH')

            <button type="submit" name="action" value="close" class="{{ $itemClass }}">
                <x-admin.icon name="shield" class="size-4 text-emerald-500" /> Close Enquiry
            </button>
            <button type="submit" name="action" value="not_interested" class="{{ $itemClass }}">
                <x-admin.icon name="x" class="size-4 text-rose-500" /> Not Interested
            </button>

            <p class="mt-1 border-t border-slate-100 px-3 pt-2 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Move to stage</p>
            @foreach (EnquiryOptions::ROW_ACTION_STAGES as $stage)
                <button type="submit" name="action" value="{{ $stage }}" @class([$itemClass, 'font-medium text-indigo-700' => $enquiry->followup_stage === $stage])>
                    <span class="size-1.5 rounded-full {{ $enquiry->followup_stage === $stage ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                    {{ EnquiryOptions::label('followup_stage', $stage) }}{{ $stage === 'payment_received' ? ' (close)' : '' }}
                </button>
            @endforeach
        </form>

        <div class="mt-1 border-t border-slate-100 pt-1">
            @if ($enquiry->whatsapp_url)
                <a href="{{ $enquiry->whatsapp_url }}" target="_blank" rel="noopener" class="{{ $itemClass }}">
                    <x-admin.icon name="chat" class="size-4 text-emerald-500" /> Send WhatsApp
                </a>
                <button type="button" class="{{ $itemClass }}" data-whatsapp-open data-whatsapp-id="{{ $enquiry->id }}" data-whatsapp-name="{{ $enquiry->customer_name }}">
                    <x-admin.icon name="document" class="size-4 text-emerald-500" /> WhatsApp Template
                </button>
            @endif
            <a href="{{ route('gym.enquiries.edit', $enquiry) }}" class="{{ $itemClass }}">
                <x-admin.icon name="document" class="size-4 text-slate-400" /> Edit
            </a>
        </div>
    </div>
</div>
