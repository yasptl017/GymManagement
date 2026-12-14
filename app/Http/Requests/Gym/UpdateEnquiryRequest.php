<?php

namespace App\Http\Requests\Gym;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Editing an enquiry changes its own details only; follow-ups are logged separately.
 */
class UpdateEnquiryRequest extends StoreEnquiryRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('enquiry'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->enquiryRules();
    }
}
