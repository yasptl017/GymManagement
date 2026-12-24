<?php

namespace App\Http\Requests\Gym;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * The Add Member form. Until a membership is assigned, a new member is kept as a new enquiry,
 * so this reuses the enquiry rules with the member form's single name fields.
 */
class StoreMemberRequest extends StoreEnquiryRequest
{
    private const string FULL_NAME_PATTERN = '/^[\pL\s.\'-]+$/u';

    /**
     * Member statuses that can be chosen while memberships are not set up.
     *
     * @var array<string, string>
     */
    public const array MEMBER_STATUSES = ['new_enquiry' => 'New Enquiry'];

    /**
     * Normalise free-text fields before validation.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'member_name' => $this->squish('member_name'),
            'guardian_name' => $this->squish('guardian_name'),
            'reference_number' => $this->squish('reference_number'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = Arr::except($this->enquiryRules(), [
            'customer_first_name', 'customer_last_name', 'guardian_first_name', 'guardian_last_name',
            'source_enquiry', 'followup_stage', 'occupation', 'batch_id',
        ]);

        return [
            ...$rules,
            'member_name' => ['required', 'string', 'max:200', 'regex:'.self::FULL_NAME_PATTERN],
            'guardian_name' => ['nullable', 'string', 'max:200', 'regex:'.self::FULL_NAME_PATTERN],
            'reference_number' => ['nullable', 'string', 'max:64'],
            'member_status' => ['required', Rule::in(array_keys(self::MEMBER_STATUSES))],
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
            'member_name.required' => 'Please enter the member name.',
            'member_name.regex' => 'Name can only contain letters and spaces.',
            'guardian_name.regex' => 'Name can only contain letters and spaces.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'member_name' => 'member name', 'guardian_name' => 'guardian contact name'];
    }

    /**
     * The validated details as enquiry attributes, with the names split into first and last.
     *
     * @return array<string, mixed>
     */
    public function memberAttributes(): array
    {
        $attributes = $this->safe()->except(['branch_id', 'member_name', 'guardian_name', 'member_status']);

        [$attributes['customer_first_name'], $attributes['customer_last_name']] = $this->splitName($this->validated('member_name'));
        [$attributes['guardian_first_name'], $attributes['guardian_last_name']] = $this->splitName($this->validated('guardian_name'));

        $attributes['source_enquiry'] = 'unknown';
        $attributes['followup_stage'] = 'untapped';

        if ($attributes['mobile_withheld']) {
            $attributes['mobile'] = null;
        }

        return $attributes;
    }

    /**
     * Split "Aarav Kumar Shah" into "Aarav" and "Kumar Shah".
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function splitName(?string $name): array
    {
        if ($name === null || $name === '') {
            return [null, null];
        }

        $parts = explode(' ', $name, 2);

        return [$parts[0], $parts[1] ?? null];
    }

    private function squish(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->squish()->toString() : null;
    }
}
