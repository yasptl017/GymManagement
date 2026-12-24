@php
    use App\Support\AccountOptions;
    $modes = AccountOptions::EXPENSE_PAYMENT_MODES;
    if ($expense && ! isset($modes[$expense->payment_mode])) {
        $modes[$expense->payment_mode] = AccountOptions::PAYMENT_MODES[$expense->payment_mode] ?? $expense->payment_mode;
    }
@endphp
<dialog id="expense-{{ $expense?->id ?? 'new' }}" class="fixed inset-0 m-auto max-h-[90dvh] w-full max-w-3xl overflow-y-auto rounded-xl border border-slate-200 bg-white p-0 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ $expense ? route('gym.accounts.expenses.update', $expense) : route('gym.accounts.expenses.store') }}" data-expense-form>
        @csrf
        @if($expense)
            @method('PUT')
        @endif
        <div class="flex items-center justify-between border-b border-slate-200 p-5">
            <h2 class="text-lg font-semibold">{{ $expense ? 'Edit' : 'Add' }} Expense</h2>
            <button type="button" data-dialog-close aria-label="Close" class="text-2xl leading-none text-slate-400 hover:text-slate-600">&times;</button>
        </div>
        <div class="grid gap-4 p-5 sm:grid-cols-2">
            <p class="text-sm font-semibold text-slate-700 sm:col-span-2">Expense Details</p>
            <x-form.select name="branch_id" label="Fitness Center" :options="$branches->pluck('name', 'id')->all()" :value="$expense?->branch_id ?? $selectedBranch?->id ?? $branches->first()?->id" required data-expense-branch />
            <x-form.input name="title" label="Expense Title" :value="$expense?->title" required maxlength="255" placeholder="e.g. Posters for Diwali." />
            <div>
                <label for="vendor_id-{{ $expense?->id ?? 'new' }}" class="mb-2 block text-sm font-medium text-slate-700">Vendor Name</label>
                <select id="vendor_id-{{ $expense?->id ?? 'new' }}" name="vendor_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" data-expense-vendor>
                    <option value="">Select a Vendor</option>
                    @foreach($vendors as $vendor)
                        <option value="{{ $vendor->id }}" data-branch="{{ $vendor->branch_id }}" @selected(old('vendor_id', $expense?->vendor_id) == $vendor->id)>{{ $vendor->name }}</option>
                    @endforeach
                </select>
            </div>
            <x-form.select name="category" label="Expense Category" :options="AccountOptions::CATEGORIES" :value="$expense?->category" placeholder="Select a Category" required />
            <x-form.input name="expense_date" label="Expense Date" type="date" :value="$expense?->expense_date?->toDateString() ?? today()->toDateString()" required />
            <x-form.select name="payment_mode" label="Mode of Payment" :options="$modes" :value="$expense?->payment_mode ?? 'CH'" :placeholder="null" required />
            <x-form.input name="principal" label="Principal Price" type="number" min="0" step="0.01" :value="$expense?->principal" required placeholder="Enter the Expense Amount" data-expense-amount />
            <x-form.input name="tax" label="GST Price" type="number" min="0" step="0.01" :value="$expense?->tax ?? 0" required placeholder="Enter the Expense GST Amount" data-expense-amount />
            <x-form.input name="total_display" label="Final Price" :value="$expense?->total ?? 0" readonly data-expense-total hint="Principal Price plus GST Price." />
            <x-form.input name="gst_number" label="GST Number" :value="$expense?->gst_number" maxlength="30" placeholder="Enter GST number, If Applicable" />
            <x-form.textarea name="note" label="Description/Note" :value="$expense?->note" required class="sm:col-span-2" maxlength="3000" />
        </div>
        <div class="flex justify-end gap-3 border-t border-slate-200 p-5">
            <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Close</button>
            <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-500">{{ $expense ? 'Edit Expense' : 'Add Expense' }}</button>
        </div>
    </form>
</dialog>
