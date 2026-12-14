<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnquiryRequest extends FormRequest
{
    private const string PHONE_PATTERN = '/^\+?[0-9]{10,15}$/';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Normalise free-text identifiers before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile_withheld' => $this->boolean('mobile_withheld'),
            'next_followup_date' => $this->input('next_followup_date') ?: today()->toDateString(),
            'gst_number' => $this->filled('gst_number') ? strtoupper(trim($this->string('gst_number'))) : null,
            'pan_number' => $this->filled('pan_number') ? strtoupper(trim($this->string('pan_number'))) : null,
            'aadhaar_number' => $this->filled('aadhaar_number') ? preg_replace('/\s+/', '', $this->string('aadhaar_number')) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $gymId = app(BranchContext::class)->gym()?->id;

        return [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('gym_id', $gymId)],

            // Basic information
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'mobile_withheld' => ['boolean'],
            'mobile' => ['exclude_if:mobile_withheld,true', 'required', 'regex:'.self::PHONE_PATTERN],
            'alternate_mobile' => ['nullable', 'regex:'.self::PHONE_PATTERN],
            'guardian_mobile' => ['nullable', 'regex:'.self::PHONE_PATTERN],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'enquiry_date' => ['required', 'date', 'before_or_equal:today'],
            'client_rep' => ['required', 'string', 'max:255'],
            'gender' => ['required', Rule::in(EnquiryOptions::keys('gender'))],
            'address' => ['nullable', 'string', 'max:1000'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'gst_number' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'aadhaar_number' => ['nullable', 'regex:/^[2-9][0-9]{11}$/'],
            'pan_number' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],

            // Lead source & assignment
            'source_promotion' => ['required', Rule::in(EnquiryOptions::keys('source_promotion'))],
            'source_enquiry' => ['required', Rule::in(EnquiryOptions::keys('source_enquiry'))],
            'primary_tag' => ['nullable', Rule::in(EnquiryOptions::keys('tag'))],
            'secondary_tag' => ['nullable', Rule::in(EnquiryOptions::keys('tag')), 'different:primary_tag'],
            'assigned_trainer' => ['nullable', 'string', 'max:255'],
            'followup_stage' => ['nullable', Rule::in(EnquiryOptions::keys('followup_stage'))],

            // First follow-up
            'followup_type' => ['required', Rule::in(EnquiryOptions::keys('followup_type'))],
            'followup_assigned_to' => ['required', 'string', 'max:255'],
            'followup_response' => ['required', Rule::in(EnquiryOptions::keys('response'))],
            'followup_convertibility' => ['required', Rule::in(EnquiryOptions::keys('convertibility'))],
            'next_followup_date' => ['required', 'date', 'after_or_equal:today'],
            'followup_contact_type' => ['required', Rule::in(EnquiryOptions::keys('contact_type'))],
            'followup_comment' => ['required', 'string', 'max:2000'],

            // Referral & remarks
            'remarks' => ['nullable', 'string', 'max:2000'],
            'referred_by_name' => ['nullable', 'string', 'max:255'],
            'referred_member_code' => ['nullable', 'string', 'max:32'],
            'third_party_referral_name' => ['nullable', 'string', 'max:255'],

            // Interests & employment
            'employment_status' => ['nullable', Rule::in(EnquiryOptions::keys('employment_status'))],
            'occupation' => ['nullable', 'string', 'max:255'],
            'interested_in' => ['nullable', 'array'],
            'interested_in.*' => [Rule::in(EnquiryOptions::keys('interest'))],

            // Location
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'pincode' => ['nullable', 'regex:/^[0-9]{4,10}$/'],

            // Emergency contact
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_email' => ['nullable', 'email', 'max:255'],
            'guardian_relation' => ['nullable', Rule::in(EnquiryOptions::keys('relation'))],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mobile.required' => 'Enter a mobile number, or tick "Customer reluctant to give mobile number".',
            '*.regex' => 'The :attribute format is invalid.',
            'gst_number.regex' => 'Enter a valid 15-character GSTIN, e.g. 24ABCDE1234F1Z5.',
            'aadhaar_number.regex' => 'Aadhaar number must be 12 digits.',
            'pan_number.regex' => 'Enter a valid PAN, e.g. ABCDE1234F.',
            'secondary_tag.different' => 'Secondary tag must differ from the primary tag.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'branch_id' => 'branch',
            'client_rep' => 'client rep',
            'followup_type' => 'type of follow up',
            'followup_assigned_to' => 'assign to',
            'followup_response' => 'response',
            'followup_convertibility' => 'convertibility',
            'followup_contact_type' => 'contact type',
            'followup_comment' => 'to do / comment',
            'next_followup_date' => 'next follow up date',
        ];
    }

    /**
     * The validated enquiry attributes, without the follow-up and branch fields.
     *
     * @return array<string, mixed>
     */
    public function enquiryAttributes(): array
    {
        $attributes = $this->safe()->except([
            'branch_id', 'followup_type', 'followup_assigned_to', 'followup_response', 'followup_convertibility',
            'next_followup_date', 'followup_contact_type', 'followup_comment',
        ]);

        if ($attributes['mobile_withheld']) {
            $attributes['mobile'] = null;
        }

        return $attributes;
    }

    /**
     * The validated attributes of the first follow-up.
     *
     * @return array{type: string, assigned_to: string, response: string, convertibility: string, contact_type: string, next_followup_date: string, comment: string}
     */
    public function followUpAttributes(): array
    {
        $validated = $this->validated();

        return [
            'type' => $validated['followup_type'],
            'assigned_to' => $validated['followup_assigned_to'],
            'response' => $validated['followup_response'],
            'convertibility' => $validated['followup_convertibility'],
            'contact_type' => $validated['followup_contact_type'],
            'next_followup_date' => $validated['next_followup_date'],
            'comment' => $validated['followup_comment'],
        ];
    }
}
