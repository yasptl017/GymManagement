<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComboOfferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Tidy the offer name before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->filled('name') ? $this->string('name')->squish()->toString() : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $gymId = app(BranchContext::class)->gym()?->getKey();

        return [
            'name' => ['required', 'string', 'max:200'],
            'membership_plan_ids' => ['required', 'array', 'min:2'],
            'membership_plan_ids.*' => ['integer', 'distinct', Rule::exists('membership_plans', 'id')->where('gym_id', $gymId)->where(fn ($query) => app(BranchContext::class)->availableIn($query))],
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
            'name.required' => 'Please enter offer name.',
            'membership_plan_ids.required' => 'Select at least two membership plans for the combo.',
            'membership_plan_ids.min' => 'Select at least two membership plans for the combo.',
            'membership_plan_ids.*.exists' => 'Choose plans from your membership plans.',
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
            'name' => 'combo offer name',
            'membership_plan_ids' => 'membership plans',
            'membership_plan_ids.*' => 'membership plan',
        ];
    }

    /**
     * The membership plans to put in the combo.
     *
     * @return list<int>
     */
    public function membershipPlanIds(): array
    {
        return array_map('intval', $this->validated('membership_plan_ids'));
    }
}
