<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\ClassOptions;
use App\Support\MembershipPlanOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The Add Program and Edit Program form.
 */
class SaveProgramRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $branchContext = app(BranchContext::class);

        return [
            'branch_id' => ['required', 'integer', Rule::in($branchContext->branches()->pluck('id')->all())],
            'name' => ['required', 'string', 'max:200'],
            'meeting_link' => ['required', 'url:http,https', 'max:2048'],
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['string', 'distinct', Rule::in(array_keys(ClassOptions::DAYS))],
            'gender' => ['required', Rule::in(array_keys(ClassOptions::GENDERS))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'program_type' => ['required', Rule::in(array_keys(ClassOptions::PROGRAM_TYPES))],
            'trainer_ids' => ['nullable', 'array'],
            'trainer_ids.*' => ['integer', Rule::in($branchContext->trainers()->pluck('id')->all())],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['string', 'distinct', Rule::in(array_keys(MembershipPlanOptions::categories()))],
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
            'categories.required' => 'Select at least one service.',
            'working_days.required' => 'Select at least one working day.',
            'end_time.after' => 'End time must be after the start time.',
        ];
    }

    /**
     * The program's own attributes.
     *
     * @return array<string, mixed>
     */
    public function programAttributes(): array
    {
        return $this->safe()->except(['branch_id', 'trainer_ids']);
    }
}
