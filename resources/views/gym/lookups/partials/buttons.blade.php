{{-- "Lookup member code" and "Lookup enquiry code" buttons. The page must include gym.lookups.partials.dialog. Pass 'membersOnly' => true to hide the enquiry button. --}}
<div class="flex flex-wrap gap-2 text-xs">
    <button type="button" data-lookup="{{ route('gym.lookups.members') }}" data-lookup-title="Lookup member code" data-lookup-page="{{ route('gym.members.index') }}" class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 font-medium text-slate-700 hover:bg-slate-200">
        <x-admin.icon name="search" class="size-3" /> Lookup member code
    </button>
    @unless ($membersOnly ?? false)
        <button type="button" data-lookup="{{ route('gym.lookups.enquiries') }}" data-lookup-title="Lookup enquiry code" data-lookup-page="{{ route('gym.enquiries.index') }}" class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 font-medium text-slate-700 hover:bg-slate-200">
            <x-admin.icon name="search" class="size-3" /> Lookup enquiry code
        </button>
    @endunless
</div>
