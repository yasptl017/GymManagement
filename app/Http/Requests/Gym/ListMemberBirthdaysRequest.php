<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\ClientFilter;
use App\Support\Demographics;
use App\Support\EnquiryOptions;
use App\Support\MemberBirthdayFilter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListMemberBirthdaysRequest extends FormRequest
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
            'source_promotion' => ['nullable', Rule::in(EnquiryOptions::keys('source_promotion'))],
            'gender' => ['nullable', Rule::in(EnquiryOptions::keys('gender'))],
            'convertibility' => ['nullable', Rule::in(EnquiryOptions::keys('convertibility'))],
            'member_status' => ['nullable', Rule::in(array_keys(MemberBirthdayFilter::MEMBER_STATUSES))],
            'client_rep' => ['nullable', Rule::in($ids($branchContext->employees()))],
            'assigned_trainer' => ['nullable', Rule::in($ids($branchContext->employees()))],
            'segment' => ['nullable', Rule::in(array_keys(ClientFilter::SEGMENTS))],
            'age_band' => ['nullable', Rule::in(EnquiryOptions::keys('age_band'))],
            'level' => ['nullable', Rule::in(array_map('strval', array_keys(Demographics::LEVELS)))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    /**
     * The validated filters, ready to apply to a query.
     */
    public function filter(): MemberBirthdayFilter
    {
        return new MemberBirthdayFilter($this->validated());
    }
}
