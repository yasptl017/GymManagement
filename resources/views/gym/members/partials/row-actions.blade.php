@php
    /** @var \App\Models\Enquiry $client */
    $itemClass = 'flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-100';
@endphp

<div class="relative inline-block text-left" data-dropdown>
    <button type="button" data-dropdown-trigger aria-expanded="false" aria-haspopup="true" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
        Actions <x-admin.icon name="chevron-down" class="size-3.5" />
    </button>

    <div data-dropdown-menu data-dropdown-fixed class="z-50 hidden w-56 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg">
        <a href="{{ route('gym.members.show', $client) }}" class="{{ $itemClass }}">
            <x-admin.icon name="eye" class="size-4 text-slate-400" /> View
        </a>
        <button type="button" class="{{ $itemClass }}" data-follow-up-for="{{ route('gym.enquiries.follow-ups.store', $client) }}" data-follow-up-id="{{ $client->id }}" data-follow-up-name="{{ $client->customer_name }}">
            <x-admin.icon name="clock" class="size-4 text-slate-400" /> Schedule Follow Up
        </button>
        <a href="{{ route('gym.enquiries.follow-ups.index', $client) }}" class="{{ $itemClass }}">
            <x-admin.icon name="document" class="size-4 text-slate-400" /> FollowUp history
        </a>

        @unless ($client->is_member)
            <form method="POST" action="{{ route('gym.enquiries.stage', $client) }}">
                @csrf
                @method('PATCH')
                <button type="submit" name="action" value="close" class="{{ $itemClass }}">
                    <x-admin.icon name="shield" class="size-4 text-emerald-500" /> Close Enquiry
                </button>
                <button type="submit" name="action" value="not_interested" class="{{ $itemClass }}">
                    <x-admin.icon name="x" class="size-4 text-rose-500" /> Not Interested
                </button>
            </form>
        @endunless

        <div class="mt-1 border-t border-slate-100 pt-1">
            @if ($client->whatsapp_url)
                <a href="{{ $client->whatsapp_url }}" target="_blank" rel="noopener" class="{{ $itemClass }}">
                    <x-admin.icon name="chat" class="size-4 text-emerald-500" /> Send Whatsapp
                </a>
            @endif
            <a href="{{ route('gym.enquiries.edit', $client) }}" class="{{ $itemClass }}">
                <x-admin.icon name="document" class="size-4 text-slate-400" /> Edit
            </a>
        </div>
    </div>
</div>
