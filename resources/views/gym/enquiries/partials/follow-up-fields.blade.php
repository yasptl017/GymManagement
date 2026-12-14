@php
    use App\Support\EnquiryOptions;

    /**
     * Follow-up fields shared by the add-enquiry form, the quick follow-up dialog and the history page.
     *
     * @var array<int|string, string> $employeeOptions
     * @var array<string, string> $typeOptions
     * @var array<string, mixed> $values
     */
@endphp

<x-form.select name="followup_type" label="Type of Follow Up" :options="$typeOptions" :value="$values['followup_type'] ?? null" :placeholder="null" required />
<x-form.select name="followup_assigned_to_id" label="Assign To" :options="$employeeOptions" :value="$values['followup_assigned_to_id'] ?? null" :placeholder="null" required />
<x-form.select name="followup_response" label="Response" :options="EnquiryOptions::for('response')" :value="$values['followup_response'] ?? null" :placeholder="null" required />
<x-form.select name="followup_convertibility" label="Convertibility" :options="EnquiryOptions::for('convertibility')" placeholder="Select the convertibility" required />

<div data-show-if="followup_convertibility=expected" @class(['grid grid-cols-1 gap-4 sm:col-span-2 sm:grid-cols-2 rounded-lg border border-violet-200 bg-violet-50/50 p-3', 'hidden' => old('followup_convertibility') !== 'expected'])>
    <x-form.input name="expected_date" label="Expected Date" type="date" :min="today()->toDateString()" required />
    <x-form.field name="expected_amount" label="Expected Amount" required>
        <div class="relative">
            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-slate-400">₹</span>
            <x-form.control name="expected_amount" type="number" min="0" step="0.01" inputmode="decimal" class="pl-7" />
        </div>
    </x-form.field>
</div>

<x-form.input name="next_followup_date" label="Next Follow Up Date" type="date" :min="today()->toDateString()" required hint="If follow up date is not selected, today's date will be added by default." />
<x-form.select name="followup_contact_type" label="Contact Type" :options="EnquiryOptions::for('contact_type')" :value="$values['followup_contact_type'] ?? null" :placeholder="null" required />

<div class="grid grid-cols-1 gap-4 sm:col-span-2 xl:col-span-3 lg:grid-cols-[2fr_1fr]">
    <x-form.textarea name="followup_comment" label="To Do / Comment" required rows="3" />
    <div class="flex flex-col gap-1.5">
        <label for="quick_message" class="text-sm font-medium text-slate-700">Quick Message</label>
        <select id="quick_message" data-fills="followup_comment" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
            <option value="">Choose to fill the comment...</option>
            @foreach (EnquiryOptions::for('quick_message') as $message)
                <option value="{{ $message }}">{{ $message }}</option>
            @endforeach
        </select>
    </div>
</div>
    
