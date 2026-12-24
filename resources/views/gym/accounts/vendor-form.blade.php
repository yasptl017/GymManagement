<dialog id="vendor-{{ $vendor?->id ?? 'new' }}" class="fixed inset-0 m-auto max-h-[90dvh] w-full max-w-3xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ $vendor ? route('gym.accounts.vendors.update', $vendor) : route('gym.accounts.vendors.store') }}">
        @csrf
        @if($vendor)
            @method('PUT')
        @endif
        <div class="flex items-center justify-between border-b border-slate-200 p-5">
            <h2 class="text-lg font-semibold">{{ $vendor ? 'Edit' : 'Add' }} Vendor</h2>
            <button type="button" data-dialog-close aria-label="Close" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2">
            @if($vendor)
                <input type="hidden" name="branch_id" value="{{ $vendor->branch_id }}">
                <p class="text-sm font-semibold text-slate-700 sm:col-span-2">{{ $vendor->branch->name }} · Vendor Details</p>
            @else
                <x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$selectedBranch?->id ?? $branches->first()?->id" required />
            @endif
            <x-form.input name="name" label="Vendor Title" :value="$vendor?->name" required maxlength="255" placeholder="e.g. Tea Vendor." />
            <x-form.input name="contact_name" label="Contact Name" :value="$vendor?->contact_name" required maxlength="255" placeholder="Name of the Contact person" />
            <x-form.input name="phone_one" label="Contact Number 1" :value="$vendor?->phone_one" maxlength="30" placeholder="Enter the Contact Number 1" />
            <x-form.input name="phone_two" label="Contact Number 2" :value="$vendor?->phone_two" maxlength="30" placeholder="Enter the Contact Number 2" />
            <x-form.input name="gst_number" label="GST Number" :value="$vendor?->gst_number" maxlength="30" placeholder="Enter the Gst number. If Applicable" />
            <x-form.textarea name="note" label="Description/Note" :value="$vendor?->note" required class="sm:col-span-2" maxlength="3000" />
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Close</button>
            <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $vendor ? 'Save Vendor' : 'Add Vendor' }}</button>
        </div>
    </form>
</dialog>
