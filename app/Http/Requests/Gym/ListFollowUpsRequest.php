<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use App\Support\FollowUpFilter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListFollowUpsRequest extends FormRequest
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
        $staff = Rule::in([FollowUpFilter::SYSTEM, ...$employeeIds]);

        return [
            'mode' => ['nullable', Rule::in(array_keys(FollowUpFilter::MODES))],
            'assigned_to' => ['nullable', $staff],
            'comment_by' => ['nullable', $staff],
            'client_rep' => ['nullable', Rule::in($employeeIds)],
            'response' => ['nullable', Rule::in(array_keys(FollowUpFilter::RESPONSES))],
            'convertibility' => ['nullable', Rule::in(EnquiryOptions::keys('convertibility'))],
            'gender' => ['nullable', Rule::in(EnquiryOptions::keys('gender'))],
            'type' => ['nullable', Rule::in(EnquiryOptions::keys('followup_type'))],
            'client_type' => ['nullable', Rule::in(['enquiry', 'member'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    /**
     * The validated filters, ready to apply to a query.
     */
    public function filter(): FollowUpFilter
    {
        return new FollowUpFilter($this->validated());
    }
}
