<?php

namespace App\Http\Requests\Gym;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * The Quick Member form: the essentials of Add Member, dated today.
 */
class StoreQuickMemberRequest extends StoreMemberRequest
{
    /**
     * Fields of the quick form, validated with the Add Member rules.
     *
     * @var list<string>
     */
    private const array FIELDS = [
        'branch_id', 'member_name', 'customer_email', 'mobile_withheld', 'country_code', 'mobile',
        'alternate_country_code', 'alternate_mobile', 'client_rep_id', 'gender', 'date_of_birth', 'enquiry_date',
        'remarks', 'reference_number', 'gst_number', 'member_status', 'interested_in', 'interested_in.*',
        'referred_by_user_id', 'referred_member_code', 'source_promotion', 'employment_status', 'company_name',
        'address_line_1', 'address_line_2', 'city', 'state', 'country', 'pincode',
        'guardian_name', 'guardian_email', 'guardian_mobile', 'guardian_relation',
    ];

    /**
     * Normalise fields and date the member today.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(['enquiry_date' => today()->toDateString()]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...Arr::only(parent::rules(), self::FIELDS),
            'gender' => ['required', Rule::in(['male', 'female'])],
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
            ...parent::attributes(),
            'company_name' => 'organization',
            'guardian_name' => 'emergency contact name',
            'guardian_email' => 'emergency contact email',
            'guardian_mobile' => 'emergency contact mobile number',
            'guardian_relation' => 'relationship',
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
            ...parent::messages(),
            'guardian_mobile.digits' => 'Emergency contact mobile number must be 10 digits.',
        ];
    }
}
