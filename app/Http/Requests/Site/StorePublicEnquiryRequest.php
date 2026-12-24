<?php

namespace App\Http\Requests\Site;

use App\Models\Branch;
use App\Support\EnquiryOptions;
use App\Support\PublicSite;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The public Enroll Now forms a visitor opens from a link or QR code of a branch.
 *
 * "client-rep" asks the visitor to choose their client rep and how they heard of the gym,
 * "client-rep-optional" lets them choose a client rep, and the plain form asks for neither.
 */
class StorePublicEnquiryRequest extends FormRequest
{
    protected const string NAME_PATTERN = '/^[\pL\s.\'-]+$/u';

    protected const string COUNTRY_CODE_PATTERN = '/^\+[0-9]{1,4}$/';

    /**
     * Anyone with the link may send the form.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_first_name' => $this->squish('customer_first_name'),
            'customer_last_name' => $this->squish('customer_last_name'),
            'customer_email' => $this->filled('customer_email') ? mb_strtolower(trim($this->string('customer_email'))) : null,
            'country_code' => $this->countryCode('country_code'),
            'alternate_country_code' => $this->countryCode('alternate_country_code'),
            'mobile' => preg_replace('/\D+/', '', (string) $this->input('mobile')),
            'alternate_mobile' => $this->filled('alternate_mobile') ? preg_replace('/\D+/', '', (string) $this->input('alternate_mobile')) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $variant = $this->variant();

        return [
            'customer_first_name' => ['required', 'string', 'max:100', 'regex:'.self::NAME_PATTERN],
            'customer_last_name' => ['required', 'string', 'max:100', 'regex:'.self::NAME_PATTERN],
            'customer_email' => ['nullable', 'email', 'max:200'],
            'country_code' => ['required', 'regex:'.self::COUNTRY_CODE_PATTERN],
            'mobile' => ['required', 'digits:10'],
            'alternate_country_code' => ['required', 'regex:'.self::COUNTRY_CODE_PATTERN],
            'alternate_mobile' => ['nullable', 'digits:10', 'different:mobile'],
            'gender' => ['required', Rule::in(EnquiryOptions::keys('gender'))],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'address_line_1' => ['nullable', 'string', 'max:200'],
            'address_line_2' => ['nullable', 'string', 'max:200'],
            'client_rep_id' => [
                $variant === null ? 'prohibited' : ($variant === 'client-rep' ? 'required' : 'nullable'),
                'integer',
                Rule::in($this->site()->employees()->pluck('id')->all()),
            ],
            'source_promotion' => [$variant === 'client-rep' ? 'required' : 'nullable', Rule::in(EnquiryOptions::keys('source_promotion'))],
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
            'customer_first_name.regex' => 'Name can only contain letters and spaces.',
            'customer_last_name.regex' => 'Name can only contain letters and spaces.',
            'mobile.digits' => 'Enter a 10 digit mobile number.',
            'alternate_mobile.digits' => 'Enter a 10 digit mobile number.',
            'alternate_mobile.different' => 'The alternate number must be different from the mobile number.',
            'client_rep_id.required' => 'Select your client rep.',
            'client_rep_id.in' => 'Select one of the listed client reps.',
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
            'customer_first_name' => 'first name', 'customer_last_name' => 'last name', 'customer_email' => 'email',
            'alternate_mobile' => 'alternate mobile number', 'date_of_birth' => 'date of birth',
            'address_line_1' => 'address', 'address_line_2' => 'street', 'source_promotion' => 'source promotion',
        ];
    }

    /**
     * The validated details as enquiry attributes.
     *
     * @return array<string, mixed>
     */
    public function enquiryAttributes(): array
    {
        return [
            ...$this->safe()->except(['source_promotion', 'signature', 'terms']),
            'source_promotion' => $this->validated('source_promotion') ?? 'enquiry_qr_or_link',
        ];
    }

    /**
     * The form variant from the link, or null for the plain Enroll Now form.
     */
    public function variant(): ?string
    {
        return $this->route('variant');
    }

    protected function site(): PublicSite
    {
        $branch = $this->route('branch');

        return PublicSite::for($branch instanceof Branch ? $branch : abort(404));
    }

    protected function squish(string $key): ?string
    {
        return $this->filled($key) ? preg_replace('/\s+/u', ' ', trim((string) $this->input($key))) : null;
    }

    private function countryCode(string $key): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->input($key));

        return $digits === '' ? '+91' : '+'.$digits;
    }
}
