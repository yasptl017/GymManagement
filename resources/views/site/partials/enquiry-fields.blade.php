{{-- Name, contact, gender, date of birth and address: shared by the public enquiry and enrollment forms. --}}
@php($addressRequired ??= false)
@php($birthRequired ??= false)

<div class="grid gap-4 sm:grid-cols-2">
    <x-form.input name="customer_first_name" label="First Name" placeholder="First name" autocomplete="given-name" maxlength="100" required />
    <x-form.input name="customer_last_name" label="Last Name" placeholder="Last name" autocomplete="family-name" maxlength="100" required />
</div>

<div class="grid gap-4 sm:grid-cols-[6rem_1fr]">
    <x-form.input name="country_code" label="Code" value="+91" maxlength="5" required />
    <x-form.input name="mobile" label="Mobile Number" type="tel" inputmode="numeric" placeholder="e.g. 9876543210" maxlength="10" autocomplete="tel-national" required />
</div>

<x-form.input name="customer_email" label="Email" type="email" placeholder="e.g. abc@gmail.com" autocomplete="email" maxlength="200" />

<div>
    <div class="grid gap-4 sm:grid-cols-[6rem_1fr]">
        <x-form.input name="alternate_country_code" label="Code" value="+91" maxlength="5" required />
        <x-form.input name="alternate_mobile" label="Alternate Mobile Number" type="tel" inputmode="numeric" placeholder="e.g. 9876543210" maxlength="10" />
    </div>
    <p class="mt-1.5 text-xs text-slate-500">Members with only an alternate number cannot use the gym's mobile app. Leave this empty unless you would rather not share your own number.</p>
</div>

<fieldset>
    <legend class="text-sm font-medium text-slate-700">Gender <span class="text-rose-500" aria-hidden="true">*</span></legend>
    <div class="mt-2 flex flex-wrap gap-4">
        @foreach (\App\Support\EnquiryOptions::for('gender') as $value => $label)
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="radio" name="gender" value="{{ $value }}" @checked(old('gender') === $value) required class="size-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                {{ $label }}
            </label>
        @endforeach
    </div>
    <x-form.error name="gender" class="mt-1" />
</fieldset>

<x-form.input name="date_of_birth" label="Date of Birth" type="date" :max="now()->subDay()->toDateString()" :required="$birthRequired" />

<div class="grid gap-4 sm:grid-cols-2">
    <x-form.input name="address_line_1" label="Address" placeholder="Flat No., Building name" maxlength="200" :required="$addressRequired" />
    <x-form.input name="address_line_2" label="Street, Area" placeholder="Street, Area" maxlength="200" :required="$addressRequired" />
</div>
