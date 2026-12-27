<?php

namespace App\Http\Requests\Gym;

use App\Support\AccountOptions;
use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Turns a preset period into its dates; a register opens on its reference default period.
     */
    protected function prepareForValidation(): void
    {
        $register = $this->route('register');
        $default = is_string($register) ? (AccountOptions::REGISTERS[$register]['period'] ?? null) : null;
        if (! $this->has('period') && ! $this->hasAny(['from', 'to']) && $default) {
            $this->merge(['period' => $default]);
        }
        $period = $this->input('period');
        if (is_string($period) && $period !== 'Custom' && isset(AccountOptions::PERIODS[$period])) {
            $range = AccountOptions::periodRange($period);
            $this->merge(['from' => $range ? $range[0]->toDateString() : null, 'to' => $range ? $range[1]->toDateString() : null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $context = app(BranchContext::class);
        $gymId = $context->gymOrFail()->id;
        $branchIds = $context->branches()->pluck('id')->all();

        return [
            'search' => ['nullable', 'string', 'max:150'],
            'period' => ['nullable', Rule::in(array_keys(AccountOptions::PERIODS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'payment_mode' => ['nullable', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))],
            'payment_status' => ['nullable', Rule::in(['paid', 'pending', 'failed'])],
            'receipt_status' => ['nullable', Rule::in(['paid', 'cancel'])],
            'status' => ['nullable', Rule::in(['active', 'pending', 'expired', 'used', 'cancelled'])],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'bounced' => ['nullable', 'boolean'],
            'plan_id' => ['nullable', 'integer', Rule::exists('membership_plans', 'id')->where('gym_id', $gymId)],
            'service' => ['nullable', 'string', 'max:100'],
            'batch_id' => ['nullable', 'integer', Rule::exists('batches', 'id')->whereIn('branch_id', $branchIds)],
            'created_by' => ['nullable', 'integer'],
            'client_rep' => ['nullable', 'integer'],
            'actor_id' => ['nullable', 'integer'],
            'trainer_id' => ['nullable', 'integer'],
            'assigned_trainer' => ['nullable', 'integer'],
            'coupon_id' => ['nullable', 'integer', Rule::exists('coupons', 'id')->where('gym_id', $gymId)],
            'date_by' => ['nullable', Rule::in(['invoice_date', 'start_date'])],
            'sub_type' => ['nullable', Rule::in(['free', 'paid'])],
            'service_type' => ['nullable', Rule::in(['gym', 'pt'])],
            'attended' => ['nullable', Rule::in(['1', '0'])],
            'expiry' => ['nullable', Rule::in(['expired', 'to_be_expired', 'bounced'])],
            'customer_type' => ['nullable', Rule::in(['enquiry', 'member'])],
            'course_type' => ['nullable', Rule::in(['free', 'paid'])],
            'category' => ['nullable', Rule::in(array_keys(AccountOptions::CATEGORIES))],
            'branch_id' => ['nullable', 'integer', Rule::in($branchIds)],
            'page' => ['nullable', 'integer', 'min:1'],
            'export' => ['nullable', Rule::in(['csv', 'print', 'incentives'])],
            'report' => ['nullable', Rule::in(['receipts', 'sales', 'updated'])],
        ];
    }
}
