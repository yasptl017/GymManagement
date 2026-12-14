{{-- Mobile, "reluctant to give mobile" and alternate mobile fields of the member forms. --}}
@php($mobileWithheld = (bool) old('mobile_withheld', $values['mobile_withheld'] ?? false))

<div class="flex flex-col gap-2 sm:col-span-2">
    <x-form.field name="mobile" label="Mobile Number" required>
        <div class="flex gap-2">
            <x-form.control name="country_code" :value="$values['country_code'] ?? null" maxlength="5" class="w-20 shrink-0 text-center" aria-label="Country code" />
            <x-form.control name="mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only data-mobile-check="{{ route('gym.enquiries.check-mobile') }}" :disabled="$mobileWithheld" required />
        </div>
        <x-form.error name="country_code" />
    </x-form.field>

    <label class="flex items-center gap-2 text-sm text-slate-600">
        <input type="checkbox" name="mobile_withheld" value="1" data-disables="mobile" @checked($mobileWithheld) class="size-4 rounded border-slate-300 accent-indigo-600">
        Customer reluctant to give Mobile Number.
    </label>

    <p data-show-if="mobile_withheld" @class(['rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800', 'hidden' => ! $mobileWithheld])>
        Members with only an alternate number <strong>cannot use your gym mobile application</strong>. Choose this only if the customer will not share their number.
    </p>

    <div data-mobile-alert class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" role="status">
        This mobile number is already <strong>registered</strong> for <span data-mobile-alert-name></span>.
        <a data-mobile-alert-link href="#" target="_blank" class="font-medium underline">View record</a>
    </div>
</div>

<x-form.field name="alternate_mobile" label="Alternate Mobile Number">
    <div class="flex gap-2">
        <x-form.control name="alternate_country_code" :value="$values['alternate_country_code'] ?? null" maxlength="5" class="w-20 shrink-0 text-center" aria-label="Alternate country code" />
        <x-form.control name="alternate_mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only />
    </div>
    <x-form.error name="alternate_country_code" />
</x-form.field>
