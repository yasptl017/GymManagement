@php
    use App\Support\EnquiryOptions;

    $title = $enquiry ? 'Edit Enquiry' : 'Add Enquiry';
    $employeeOptions = $employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])->all();
    $trainerOptions = $trainers->mapWithKeys(fn ($trainer) => [$trainer->id => $trainer->name])->all();
@endphp

<x-layouts.admin :title="$title" :panel="\App\Support\AdminPanel::Gym">
    <x-slot:header>
        <div>
            <nav class="mb-1 flex items-center gap-1 text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('gym.dashboard') }}" class="hover:text-slate-700">Dashboard</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <a href="{{ route('gym.enquiries.index') }}" class="hover:text-slate-700">Enquiries</a>
                <x-admin.icon name="chevron-right" class="size-3" />
                <span class="text-slate-700">{{ $enquiry ? $enquiry->code : 'Add' }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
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

    @if ($enquiry?->signature_path)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm">
            <p class="text-slate-700">Signed the enrollment form{{ $enquiry->signed_at ? ' on '.$enquiry->signed_at->format('d M Y, h:i A') : '' }}.</p>
            <a href="{{ route('gym.enquiries.signature', $enquiry) }}" target="_blank" rel="noopener" class="font-medium text-indigo-600 hover:text-indigo-500">View signature</a>
        </div>
    @endif

    <form method="POST" action="{{ $enquiry ? route('gym.enquiries.update', $enquiry) : route('gym.enquiries.store') }}" class="flex flex-col gap-6" autocomplete="off" novalidate>
        @csrf
        @if ($enquiry)
            @method('PUT')
        @endif

        {{-- Basic information --}}
        <x-form.section title="Enquiry Basic Information" description="Who is enquiring and how to reach them." icon="user">
            <x-form.select name="branch_id" label="Branch" :options="$branches->pluck('name', 'id')->all()" :value="$values['branch_id'] ?? null" required />

            <x-form.field name="customer_first_name" label="Customer Name" required class="sm:col-span-2">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <x-form.control name="customer_first_name" :value="$values['customer_first_name'] ?? null" placeholder="First name" maxlength="200" data-letters-only required />
                    <x-form.control name="customer_last_name" :value="$values['customer_last_name'] ?? null" placeholder="Last name" maxlength="200" data-letters-only aria-label="Customer last name" />
                </div>
                <x-form.error name="customer_last_name" />
            </x-form.field>

            <x-form.input name="customer_email" :value="$values['customer_email'] ?? null" label="Customer Email" type="email" placeholder="e.g. abc@gmail.com" maxlength="200" />

            <div class="flex flex-col gap-2 sm:col-span-2">
                <x-form.field name="mobile" label="Mobile Number" required>
                    <div class="flex gap-2">
                        <x-form.control name="country_code" :value="$values['country_code'] ?? null" maxlength="5" class="w-20 shrink-0 text-center" aria-label="Country code" />
                        <x-form.control name="mobile" :value="$values['mobile'] ?? null" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only data-mobile-check="{{ route('gym.enquiries.check-mobile', array_filter(['except' => $enquiry?->id])) }}" :disabled="(bool) old('mobile_withheld', $values['mobile_withheld'] ?? false)" required />
                    </div>
                    <x-form.error name="country_code" />
                </x-form.field>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="mobile_withheld" value="1" data-disables="mobile" @checked(old('mobile_withheld', $values['mobile_withheld'] ?? false)) class="size-4 rounded border-slate-300 accent-indigo-600">
                    Customer reluctant to give Mobile Number.
                </label>

                <p data-show-if="mobile_withheld" @class(['rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800', 'hidden' => ! old('mobile_withheld', $values['mobile_withheld'] ?? false)])>
                    By adding this you understand that members with only an alternate number <strong>cannot use your gym mobile application</strong>. Strongly recommended not to choose this option unless the customer is reluctant to give their phone number.
                </p>

                <div data-mobile-alert class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700" role="status">
                    This mobile number is already <strong>registered</strong> for <span data-mobile-alert-name></span>.
                    <a data-mobile-alert-link href="#" target="_blank" class="font-medium underline">View enquiry</a>
                </div>
            </div>

            <x-form.field name="alternate_mobile" label="Alternate Mobile Number">
                <div class="flex gap-2">
                    <x-form.control name="alternate_country_code" :value="$values['alternate_country_code'] ?? null" maxlength="5" class="w-20 shrink-0 text-center" aria-label="Alternate country code" />
                    <x-form.control name="alternate_mobile" :value="$values['alternate_mobile'] ?? null" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only />
                </div>
                <x-form.error name="alternate_country_code" />
            </x-form.field>

            <x-form.input name="guardian_mobile" :value="$values['guardian_mobile'] ?? null" label="Guardian Contact Mobile Number" type="tel" inputmode="numeric" maxlength="10" placeholder="e.g. 9876543210" data-digits-only />
            <x-form.input name="date_of_birth" label="Date of Birth" type="date" :value="$values['date_of_birth'] ?? null" :max="today()->subDay()->toDateString()" />
            <x-form.input name="enquiry_date" label="Enquiry Date" type="date" :value="$values['enquiry_date'] ?? null" :max="today()->toDateString()" required />
            <x-form.select name="client_rep_id" :value="$values['client_rep_id'] ?? null" label="Client Rep" :options="$employeeOptions" :placeholder="null" required />

            <fieldset class="flex flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-medium text-slate-700">Gender <span class="text-rose-500" aria-hidden="true">*</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (EnquiryOptions::for('gender') as $value => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700">
                            <input type="radio" name="gender" value="{{ $value }}" @checked(old('gender', $values['gender'] ?? null) === $value) class="accent-indigo-600">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-form.error name="gender" />
            </fieldset>

            <x-form.field name="address_line_1" label="Address" class="sm:col-span-2">
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <x-form.control name="address_line_1" :value="$values['address_line_1'] ?? null" placeholder="Flat No., Building name" maxlength="200" />
                    <x-form.control name="address_line_2" :value="$values['address_line_2'] ?? null" placeholder="Street, Area" maxlength="200" aria-label="Street, Area" />
                </div>
                <x-form.error name="address_line_2" />
            </x-form.field>

            <x-form.input name="company_name" :value="$values['company_name'] ?? null" label="Customer Company Name" maxlength="200" />
            <x-form.input name="gst_number" :value="$values['gst_number'] ?? null" label="Customer GST Number" placeholder="e.g. 24ABCDE1234F1Z5" maxlength="15" />
            <x-form.input name="aadhaar_number" :value="$values['aadhaar_number'] ?? null" label="Aadhaar Number" inputmode="numeric" placeholder="e.g. 3675 9834 6012" maxlength="14" hint="Stored encrypted." />
            <x-form.input name="pan_number" :value="$values['pan_number'] ?? null" label="PAN Number" placeholder="Enter PAN number" maxlength="10" hint="Stored encrypted." />
        </x-form.section>

        {{-- Lead source & assignment --}}
        <x-form.section title="Lead Source & Assignment" description="Where the enquiry came from and who owns it." icon="chart">
            <x-form.select name="source_promotion" :value="$values['source_promotion'] ?? null" label="Source Promotion" :options="EnquiryOptions::for('source_promotion')" :placeholder="null" required />
            <x-form.select name="source_enquiry" :value="$values['source_enquiry'] ?? null" label="Source Enquiry" :options="EnquiryOptions::for('source_enquiry')" :placeholder="null" required />
            <x-form.select name="followup_stage" label="Followup Stage" :options="$enquiry ? EnquiryOptions::for('followup_stage') : EnquiryOptions::only('followup_stage', EnquiryOptions::INITIAL_STAGES)" :value="$values['followup_stage'] ?? null" :placeholder="null" />
            <x-form.select name="primary_tag" :value="$values['primary_tag'] ?? null" label="Primary Tag" :options="EnquiryOptions::for('tag')" placeholder="Select Primary Tag" />
            <x-form.select name="secondary_tag" :value="$values['secondary_tag'] ?? null" label="Secondary Tag" :options="EnquiryOptions::for('tag')" placeholder="Select Secondary Tag" />
            <x-form.select name="assigned_trainer_id" :value="$values['assigned_trainer_id'] ?? null" label="Assign Trainer" :options="$trainerOptions" placeholder="Assign Trainer" />
            @if ($enquiry)
                <x-form.select name="batch_id" :value="$values['batch_id'] ?? null" label="Fixed Batch" :options="$batches->mapWithKeys(fn ($batch) => [$batch->id => $batch->name.' ('.$batch->time_label.') · '.$batch->branch->name])->all()" placeholder="Not Assigned" hint="The batch this member attends regularly." />
            @endif
        </x-form.section>

        @unless ($enquiry)
            {{-- First follow-up --}}
            <x-form.section title="Add Follow Up" description="Plan the next contact with this lead." icon="clock">
                @include('gym.enquiries.partials.follow-up-fields', [
                    'typeOptions' => EnquiryOptions::only('followup_type', EnquiryOptions::INITIAL_FOLLOW_UP_TYPES),
                    'values' => $values,
                ])
            </x-form.section>
        @endunless

        {{-- Remarks & referral --}}
        <x-form.section title="Remarks & Referral" description="Fill in any one referral option." icon="users">
            <x-form.textarea name="remarks" :value="$values['remarks'] ?? null" label="Remarks / Summary" rows="3" class="sm:col-span-2 xl:col-span-3" />

            <div class="grid grid-cols-1 items-start gap-4 sm:col-span-2 xl:col-span-3 xl:grid-cols-[1fr_auto_1fr_auto_1fr]">
                <x-form.select name="referred_by_user_id" :value="$values['referred_by_user_id'] ?? null" label="Referral by" :options="$employeeOptions" placeholder="Referral by Trainer/Employee" />
                <span class="text-center text-xs font-semibold text-slate-400 uppercase xl:pt-9">or</span>
                <div class="flex flex-col gap-2">
                    <x-form.input name="referred_member_code" :value="$values['referred_member_code'] ?? null" label="Member Id" placeholder="Enter Member Code" maxlength="32" />
                    @include('gym.lookups.partials.buttons')
                </div>
                <span class="text-center text-xs font-semibold text-slate-400 uppercase xl:pt-9">or</span>
                <x-form.input name="third_party_referral_name" :value="$values['third_party_referral_name'] ?? null" label="Third Party Referral Name" placeholder="Write third party referral name" maxlength="200" />
            </div>
        </x-form.section>

        {{-- Optional fields --}}
        <div class="flex justify-end">
            <button type="button" data-toggles="optional-fields" data-label-shown="Hide optional fields" data-label-hidden="Show optional fields" aria-expanded="true" aria-controls="optional-fields" class="group inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <x-admin.icon name="chevron-down" class="size-4 transition-transform group-aria-[expanded=false]:-rotate-90" />
                <span data-toggle-label>Hide optional fields</span>
            </button>
        </div>

        <div id="optional-fields" class="flex flex-col gap-6">
            <x-form.section title="Interested Gym Services & Employment" description="Select the categories the customer is interested in." icon="heart">
                <x-form.select name="employment_status" :value="$values['employment_status'] ?? null" label="Employment Status" :options="EnquiryOptions::for('employment_status')" :placeholder="null" />
                <x-form.input name="occupation" :value="$values['occupation'] ?? null" label="Occupation" maxlength="200" />
                <fieldset class="flex flex-col gap-1.5 sm:col-span-2 xl:col-span-3">
                    <legend class="mb-1.5 text-sm font-medium text-slate-700">Interested In</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (\App\Support\MembershipPlanOptions::offered() as $value => $label)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 has-checked:border-indigo-500 has-checked:bg-indigo-50 has-checked:text-indigo-700">
                                <input type="checkbox" name="interested_in[]" value="{{ $value }}" @checked(in_array($value, old('interested_in', $values['interested_in'] ?? []), true)) class="size-4 rounded accent-indigo-600">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <x-form.error name="interested_in.*" />
                </fieldset>
            </x-form.section>

            <x-form.section title="Customer Address" description="The customer's exact address helps pinpoint the location on the map." icon="home">
                <x-form.input name="city" :value="$values['city'] ?? null" label="City" maxlength="200" />
                <x-form.input name="state" :value="$values['state'] ?? null" label="State" maxlength="200" />
                <x-form.input name="country" :value="$values['country'] ?? null" label="Country" maxlength="200" />
                <x-form.input name="pincode" :value="$values['pincode'] ?? null" label="Pincode" inputmode="numeric" maxlength="10" data-digits-only />
            </x-form.section>

            <x-form.section title="Emergency Contact" description="Names and numbers of people to contact on the customer's behalf in an emergency." icon="shield">
                <x-form.field name="guardian_first_name" label="Guardian Contact Name" class="sm:col-span-2">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <x-form.control name="guardian_first_name" :value="$values['guardian_first_name'] ?? null" placeholder="First name" maxlength="200" data-letters-only />
                        <x-form.control name="guardian_last_name" :value="$values['guardian_last_name'] ?? null" placeholder="Last name" maxlength="200" data-letters-only aria-label="Guardian last name" />
                    </div>
                    <x-form.error name="guardian_last_name" />
                </x-form.field>
                <x-form.input name="guardian_email" :value="$values['guardian_email'] ?? null" label="Guardian Contact Email" type="email" placeholder="e.g. abc@gmail.com" maxlength="200" />
                <x-form.input name="guardian_relation" :value="$values['guardian_relation'] ?? null" label="Relation with Guardian" maxlength="200" />
            </x-form.section>
        </div>

        {{-- Actions --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:flex-row sm:items-center sm:px-6">
            <a href="{{ route('gym.enquiries.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 sm:mr-auto">Back</a>
            @if ($enquiry)
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save changes</button>
            @else
                <button type="submit" name="action" value="save" class="inline-flex items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Save</button>
                <button type="submit" name="action" value="save_and_close" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">Save &amp; Close</button>
            @endif
        </div>
    </form>

    @include('gym.lookups.partials.dialog')
</x-layouts.admin>
