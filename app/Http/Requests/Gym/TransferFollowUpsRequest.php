<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\FollowUpFilter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferFollowUpsRequest extends FormRequest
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
        $employeeIds = app(BranchContext::class)->employees()->pluck('id')->map(fn (int $id): string => (string) $id)->all();

        return [
            'transfer_from' => ['required', Rule::in([FollowUpFilter::SYSTEM, ...$employeeIds])],
            'transfer_to' => ['required', Rule::in($employeeIds), 'different:transfer_from'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transfer_to.different' => 'Choose a different staff member to transfer the follow ups to.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['transfer_from' => 'staff to transfer from', 'transfer_to' => 'staff to transfer to'];
    }
}
