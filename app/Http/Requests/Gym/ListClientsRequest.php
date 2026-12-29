<?php

namespace App\Http\Requests\Gym;

use App\Models\Batch;
use App\Support\BranchContext;
use App\Support\ClientFilter;
use App\Support\Demographics;
use App\Support\EnquiryOptions;
use App\Support\MembershipPlanOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Search and filters of the My Members and Client DataBase lists.
 */
class ListClientsRequest extends FormRequest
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
        $ids = fn ($users): array => $users->pluck('id')->map(fn (int $id): string => (string) $id)->all();

        return [
            'search' => ['nullable', 'string', 'max:100'],
            'view' => ['nullable', Rule::in(['deactivated'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'source_promotion' => ['nullable', Rule::in(EnquiryOptions::keys('source_promotion'))],
            'gender' => ['nullable', Rule::in(EnquiryOptions::keys('gender'))],
            'employment_status' => ['nullable', Rule::in(EnquiryOptions::keys('employment_status'))],
            'convertibility' => ['nullable', Rule::in(EnquiryOptions::keys('convertibility'))],
            'client_rep' => ['nullable', Rule::in(['none', ...$ids($branchContext->employees())])],
            'assigned_trainer' => ['nullable', Rule::in($ids($branchContext->trainers()))],
            'member_status' => ['nullable', Rule::in(array_keys(ClientFilter::MEMBER_STATUSES))],
            'service' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'client_type' => ['nullable', Rule::in(array_keys(ClientFilter::CLIENT_TYPES))],
            'plan' => ['nullable', Rule::in($branchContext->availableIn($branchContext->gymOrFail()->membershipPlans())->pluck('id')->map(fn (int $id): string => (string) $id)->all())],
            'age_band' => ['nullable', Rule::in(EnquiryOptions::keys('age_band'))],
            'level' => ['nullable', Rule::in(array_map('strval', array_keys(Demographics::LEVELS)))],
            'segment' => ['nullable', Rule::in(array_keys(ClientFilter::SEGMENTS))],
            'batch' => ['nullable', Rule::in(['none', ...Batch::query()->whereIn('branch_id', $branchContext->branches()->pluck('id'))->pluck('id')->map(fn (int $id): string => (string) $id)])],
        ];
    }

    /**
     * The validated filters, ready to apply to a query.
     */
    public function filter(): ClientFilter
    {
        return new ClientFilter($this->validated());
    }
}
