@php
    use App\Http\Requests\Gym\StoreMemberRequest;
    use App\Support\EnquiryOptions;

    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $trainerOptions = $trainers->mapWithKeys(fn ($trainer) => [$trainer->id => $trainer->name])->all();
    $mobileWithheld = (bool) old('mobile_withheld', $values['mobile_withheld'] ?? false);
@endphp

<x-layouts.admin title="Add Member" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.members.index') }}" class="hover:text-slate-700">Members</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">Add</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Add Member</h1>
                <x-admin.branch-scope :branch="$selectedBranch" />
            </div>
            <p class="mt-1 text-sm text-slate-500">Fields marked <span class="text-rose-500">*</span> are required.</p>
        </div>
    </x-slot:header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            Please fix the {{ $errors->count() }} highlighted {{ Str::plural('field', $errors->count()) }} below.
        </div>
    @endif

    <form method="POST" action="{{ route('gym.members.store') }}" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf

        {{-- Member information --}}
        <x-form.section title="Member Information" description="Who the member is and how to reach them." icon="user">
            <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$values['branch_id'] ?? null" required />
            <x-form.input name="member_name" label="Member Name" placeholder="e.g. Aarav Shah" maxlength="200" data-letters-only required />
            <x-form.input name="customer_email" label="Member Email" type="email" placeholder="e.g. abc@gmail.com" maxlength="200" />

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

            <x-form.input name="date_of_birth" label="Date of Birth" type="date" :max="today()->subDay()->toDateString()" />
            <x-form.input name="enquiry_date" label="Enquiry Date" type="date" :value="$values['enquiry_date'] ?? null" :max="today()->toDateString()" required />
            <x-form.select name="client_rep_id" label="Client Rep" :options="$employeeOptions" :value="$values['client_rep_id'] ?? null" :placeholder="null" required />

            <fieldset class="flex flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Gender <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (EnquiryOptions::for('gender') as $value => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700">
                            <input type="radio" name="gender" value="{{ $value }}" @checked(old('gender') === $value) class="accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="gender" />
            </fieldset>

            <x-form.input name="reference_number" label="Reference Number" maxlength="64" />
            <x-form.input name="aadhaar_number" label="Aadhaar Number" inputmode="numeric" placeholder="e.g. 3675 9834 6012" maxlength="14" hint="Stored encrypted." />
            <x-form.input name="pan_number" label="PAN Number" placeholder="e.g. ABCDE1234F" maxlength="10" hint="Stored encrypted." />
            <x-form.input name="gst_number" label="Customer GST Number" placeholder="e.g. 24ABCDE1234F1Z5" maxlength="15" />
            <x-form.input name="company_name" label="Customer Company Name" maxlength="200" />
            <x-form.select name="assigned_trainer_id" label="Assign Trainer" :options="$trainerOptions" placeholder="Assign Trainer" />
        </x-form.section>

        {{-- Member status --}}
        <x-form.section title="Member Status" description="How this member is added." icon="shield">
            <div class="flex items-start gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-2.5 text-sm text-sky-800 sm:col-span-2 xl:col-span-3">
                <x-admin.icon name="document" class="mt-0.5 size-4 shrink-0" />
                <p>The member will be added to your Enquiries until you assign a membership to them.</p>
            </div>
            <x-form.select name="member_status" label="Member Status" :options="StoreMemberRequest::MEMBER_STATUSES" :value="$values['member_status'] ?? null" :placeholder="null" required />
            <x-form.textarea name="remarks" label="Remarks / Summary" rows="3" class="sm:col-span-2" />
        </x-form.section>

        {{-- Referral --}}
        <x-form.section title="Referral" description="Select the categories the customer is interested in, and fill in any one referral option." icon="users">
            <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Interested In</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (EnquiryOptions::for('interest') as $value => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700">
                            <input type="checkbox" name="interested_in[]" value="{{ $value }}" @checked(in_array($value, old('interested_in', $values['interested_in'] ?? []), true)) class="size-4 rounded accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="interested_in.*" />
            </fieldset>

            <div class="grid grid-cols-1 items-start gap-4 sm:col-span-2 xl:col-span-3 xl:grid-cols-[1fr_auto_1fr_auto_1fr]">
                <x-form.select name="referred_by_user_id" label="Referral by" :options="$employeeOptions" placeholder="Referral by Trainer/Employee" />
                <span class="text-center text-xs font-semibold text-slate-400 uppercase xl:pt-9">or</span>
                <x-form.input name="referred_member_code" label="Member Id" placeholder="Enter Member Code" maxlength="32" />
                <span class="text-center text-xs font-semibold text-slate-400 uppercase xl:pt-9">or</span>
                <x-form.input name="third_party_referral_name" label="Third Party Referral Name" placeholder="Write third party referral name" maxlength="200" />
            </div>

            <x-form.select name="source_promotion" label="Source Promotion" :options="EnquiryOptions::for('source_promotion')" :value="$values['source_promotion'] ?? null" :placeholder="null" required />
            <x-form.select name="primary_tag" label="Primary Tag" :options="EnquiryOptions::for('tag')" placeholder="Select Primary Tag" />
            <x-form.select name="secondary_tag" label="Secondary Tag" :options="EnquiryOptions::for('tag')" placeholder="Select Secondary Tag" />
            <x-form.select name="employment_status" label="Employment Status" :options="EnquiryOptions::for('employment_status')" :value="$values['employment_status'] ?? null" :placeholder="null" />
        </x-form.section>

        {{-- Address --}}
        <x-form.section title="Customer Address" description="The customer's exact address helps pinpoint the location on the map." icon="home">
            <x-form.field name="address_line_1" label="Address" class="sm:col-span-2 xl:col-span-3">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <x-form.control name="address_line_1" placeholder="Flat No., Building name" maxlength="200" />
                    <x-form.control name="address_line_2" placeholder="Street, Area" maxlength="200" aria-label="Street, Area" />
                </div>
                <x-form.error name="address_line_2" />
            </x-form.field>
            <x-form.input name="city" label="City" maxlength="200" />
            <x-form.input name="state" label="State" maxlength="200" />
            <x-form.input name="country" label="Country" :value="$values['country'] ?? null" maxlength="200" />
            <x-form.input name="pincode" label="Pincode" inputmode="numeric" maxlength="10" data-digits-only />
        </x-form.section>

        {{-- Emergency contact --}}
        <x-form.section title="Emergency Contact" description="Names and numbers of people to contact on the customer's behalf in an emergency." icon="shield">
            <x-form.input name="guardian_name" label="Guardian Contact Name" maxlength="200" data-letters-only />
            <x-form.input name="guardian_email" label="Guardian Contact Email" type="email" placeholder="e.g. abc@gmail.com" maxlength="200" />
            <x-form.input name="guardian_mobile" label="Guardian Contact Mobile Number" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only />
            <x-form.input name="guardian_relation" label="Relation with Guardian" maxlength="200" />
        </x-form.section>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ route('gym.members.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
            <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
        </div>
    </form>
</x-layouts.admin>
