<?php

namespace App\Http\Requests\Gym;

use App\Http\Requests\Gym\Concerns\ValidatesFollowUp;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnquiryRequest extends FormRequest
{
    use ValidatesFollowUp;

    private const string NAME_PATTERN = '/^[\pL\s.\'-]+$/u';

    private const string COUNTRY_CODE_PATTERN = '/^\+[0-9]{1,4}$/';

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->branchContext()->gym() !== null;
    }

    /**
     * Normalise free-text identifiers before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->prepareFollowUpForValidation();

        $this->merge([
            'mobile_withheld' => $this->boolean('mobile_withheld'),
            'country_code' => $this->normaliseCountryCode($this->input('country_code')),
            'alternate_country_code' => $this->normaliseCountryCode($this->input('alternate_country_code')),
            'gst_number' => $this->upperOrNull('gst_number'),
            'pan_number' => $this->upperOrNull('pan_number'),
            'aadhaar_number' => $this->filled('aadhaar_number') ? preg_replace('/\D+/', '', $this->string('aadhaar_number')) : null,
            'referred_member_code' => $this->normaliseClientCode($this->input('referred_member_code')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->enquiryRules(),
            ...$this->followUpRules(EnquiryOptions::INITIAL_FOLLOW_UP_TYPES),
        ];
    }

    /**
     * Rules for the enquiry's own fields.
     *
     * @return array<string, array<mixed>>
     */
    protected function enquiryRules(): array
    {
        $gymId = $this->branchContext()->gym()?->id;
        $employeeIds = $this->branchContext()->employees()->pluck('id')->all();
        $trainerIds = $this->branchContext()->trainers()->pluck('id')->all();

        return [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('gym_id', $gymId)],

            // Basic information
            'customer_first_name' => ['required', 'string', 'max:200', 'regex:'.self::NAME_PATTERN],
            'customer_last_name' => ['nullable', 'string', 'max:200', 'regex:'.self::NAME_PATTERN],
            'customer_email' => ['nullable', 'email', 'max:200'],
            'mobile_withheld' => ['boolean'],
            'country_code' => ['required', 'regex:'.self::COUNTRY_CODE_PATTERN],
            'mobile' => ['exclude_if:mobile_withheld,true', 'required', 'digits:10'],
            'alternate_country_code' => ['required', 'regex:'.self::COUNTRY_CODE_PATTERN],
            'alternate_mobile' => [Rule::requiredIf($this->boolean('mobile_withheld')), 'nullable', 'digits:10'],
            'guardian_mobile' => ['nullable', 'digits:10'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'enquiry_date' => ['required', 'date', 'before_or_equal:today'],
            'client_rep_id' => ['required', 'integer', Rule::in($employeeIds)],
            'gender' => ['required', Rule::in(EnquiryOptions::keys('gender'))],
            'address_line_1' => ['nullable', 'string', 'max:200'],
            'address_line_2' => ['nullable', 'string', 'max:200'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'gst_number' => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'aadhaar_number' => ['nullable', 'regex:/^[2-9][0-9]{11}$/'],
            'pan_number' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],

            // Lead source & assignment
            'source_promotion' => ['required', Rule::in(EnquiryOptions::keys('source_promotion'))],
            'source_enquiry' => ['required', Rule::in(EnquiryOptions::keys('source_enquiry'))],
            'primary_tag' => ['nullable', Rule::in(EnquiryOptions::keys('tag'))],
            'secondary_tag' => ['nullable', Rule::in(EnquiryOptions::keys('tag')), 'different:primary_tag'],
            'assigned_trainer_id' => ['nullable', 'integer', Rule::in($trainerIds)],
            'followup_stage' => ['nullable', Rule::in(EnquiryOptions::keys('followup_stage'))],
            'batch_id' => ['nullable', 'integer', Rule::exists('batches', 'id')->where(fn ($query) => $query
                ->whereIn('branch_id', $this->branchContext()->branches()->pluck('id'))
                ->where('branch_id', $this->integer('branch_id'))
                ->whereNull('deactivated_at'))],

            // Remarks & referral
            'remarks' => ['nullable', 'string', 'max:2000'],
            'referred_by_user_id' => ['nullable', 'integer', Rule::in($employeeIds)],
            'referred_member_code' => ['nullable', 'string', 'max:32', $this->existingClientCode()],
            'third_party_referral_name' => ['nullable', 'string', 'max:200'],

            // Optional: interests & employment
            'employment_status' => ['nullable', Rule::in(EnquiryOptions::keys('employment_status'))],
            'occupation' => ['nullable', 'string', 'max:200'],
            'interested_in' => ['nullable', 'array'],
            'interested_in.*' => [Rule::in(EnquiryOptions::keys('interest'))],

            // Optional: location
            'city' => ['nullable', 'string', 'max:200'],
            'state' => ['nullable', 'string', 'max:200'],
            'country' => ['nullable', 'string', 'max:200'],
            'pincode' => ['nullable', 'regex:/^[0-9]{4,10}$/'],

            // Optional: emergency contact
            'guardian_first_name' => ['nullable', 'string', 'max:200', 'regex:'.self::NAME_PATTERN],
            'guardian_last_name' => ['nullable', 'string', 'max:200', 'regex:'.self::NAME_PATTERN],
            'guardian_email' => ['nullable', 'email', 'max:200'],
            'guardian_relation' => ['nullable', 'string', 'max:200'],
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
            ...$this->followUpMessages(),
            'customer_first_name.required' => 'Please enter customer first name.',
            'customer_first_name.regex' => 'Name can only contain letters and spaces.',
            'customer_last_name.regex' => 'Name can only contain letters and spaces.',
            'mobile.required' => 'Enter a mobile number, or tick "Customer reluctant to give Mobile Number".',
            'mobile.digits' => 'Mobile number must be 10 digits.',
            'alternate_mobile.required' => 'Enter an alternate mobile number when the customer will not share their mobile.',
            'alternate_mobile.digits' => 'Alternate mobile number must be 10 digits.',
            'guardian_mobile.digits' => 'Guardian mobile number must be 10 digits.',
            '*.regex' => 'The :attribute format is invalid.',
            'gst_number.regex' => 'Enter a valid 15-character GSTIN, e.g. 24ABCDE1234F1Z5.',
            'aadhaar_number.regex' => 'Aadhaar number must be 12 digits.',
            'pan_number.regex' => 'Enter a valid PAN, e.g. ABCDE1234F.',
            'secondary_tag.different' => 'Secondary tag must differ from the primary tag.',
            'client_rep_id.in' => 'Choose a client rep from your team.',
            'assigned_trainer_id.in' => 'Choose one of your trainers.',
            'referred_by_user_id.in' => 'Choose someone from your team.',
            'batch_id.exists' => 'Choose an active batch of the selected branch.',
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
            ...$this->followUpAttributeNames(),
            'branch_id' => 'branch',
            'customer_first_name' => 'first name',
            'customer_last_name' => 'last name',
            'client_rep_id' => 'client rep',
            'guardian_first_name' => 'guardian first name',
            'guardian_last_name' => 'guardian last name',
        ];
    }

    /**
     * The validated enquiry attributes, without the follow-up and branch fields.
     *
     * @return array<string, mixed>
     */
    public function enquiryAttributes(): array
    {
        $attributes = $this->safe()->except(['branch_id', ...self::$followUpFields]);

        if ($attributes['mobile_withheld']) {
            $attributes['mobile'] = null;
        }

        return $attributes;
    }

    /**
     * Member Id must be the code of another client of this gym, as the member and enquiry lookups show it.
     */
    private function existingClientCode(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $id = is_string($value) ? Enquiry::idFromCode($value) : null;
            $self = $this->route('enquiry');

            $exists = $id !== null
                && $id !== ($self instanceof Enquiry ? $self->id : null)
                && Enquiry::query()->whereKey($id)->whereIn('branch_id', $this->branchContext()->branches()->pluck('id'))->exists();

            if (! $exists) {
                $fail('No other member or enquiry has this code. Use "Lookup member code" to find it.');
            }
        };
    }

    /**
     * "enq-42" or "42" becomes "ENQ-000042"; anything else is kept as typed so validation can reject it.
     */
    private function normaliseClientCode(mixed $code): ?string
    {
        $code = trim((string) $code);

        if ($code === '') {
            return null;
        }

        $id = Enquiry::idFromCode($code);

        return $id === null ? $code : Enquiry::codeFor($id);
    }

    protected function branchContext(): BranchContext
    {
        return app(BranchContext::class);
    }

    private function normaliseCountryCode(mixed $code): string
    {
        $digits = preg_replace('/\D+/', '', (string) $code);

        return $digits === '' ? '+91' : '+'.$digits;
    }

    private function upperOrNull(string $key): ?string
    {
        return $this->filled($key) ? strtoupper(trim($this->string($key))) : null;
    }
}
