<?php

namespace App\Http\Requests\Gym;

use App\Models\Subscription;
use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use App\Support\SubscriptionFilter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListSubscriptionsRequest extends FormRequest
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
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'gender' => ['nullable', 'array'],
            'gender.*' => [Rule::in(EnquiryOptions::keys('gender'))],
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::in(array_keys(SubscriptionFilter::STATUSES))],
            'payment_status' => ['nullable', 'array'],
            'payment_status.*' => [Rule::in(array_keys(Subscription::PAYMENT_STATUSES))],
            'bounced' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The validated filters, ready to apply to a query.
     */
    public function filter(): SubscriptionFilter
    {
        return new SubscriptionFilter($this->validated());
    }
}
