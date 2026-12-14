<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\EnquiryFilter;
use App\Support\EnquiryOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEnquiriesRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
            'view' => ['nullable', Rule::in(['deactivated'])],
            'period' => ['nullable', Rule::in(array_keys(EnquiryFilter::periods()))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'date_basis' => ['nullable', Rule::in(['created', 'follow_up'])],
            'source_promotion' => ['nullable', Rule::in(EnquiryOptions::keys('source_promotion'))],
            'source_enquiry' => ['nullable', Rule::in(EnquiryOptions::keys('source_enquiry'))],
            'gender' => ['nullable', Rule::in(EnquiryOptions::keys('gender'))],
            'age_band' => ['nullable', Rule::in(EnquiryOptions::keys('age_band'))],
            'convertibility' => ['nullable', Rule::in(EnquiryOptions::keys('convertibility'))],
            'status' => ['nullable', Rule::in(EnquiryOptions::keys('status'))],
            'client_rep' => ['nullable', Rule::in(['none', ...$branchContext->employees()->pluck('id')->map(fn (int $id): string => (string) $id)])],
            'on_trial' => ['nullable', Rule::in(['yes', 'no'])],
            'followup_stage' => ['nullable', Rule::in(EnquiryOptions::keys('followup_stage'))],
            'assigned_trainer' => ['nullable', Rule::in($branchContext->trainers()->pluck('id')->map(fn (int $id): string => (string) $id))],
            'interested_in' => ['nullable', 'array'],
            'interested_in.*' => [Rule::in(EnquiryOptions::keys('interest'))],
        ];
    }

    /**
     * The validated filters, ready to apply to a query.
     */
    public function filter(): EnquiryFilter
    {
        return new EnquiryFilter($this->validated());
    }
}
