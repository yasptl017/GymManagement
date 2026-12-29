<?php

namespace App\Http\Requests\Gym;

use App\Support\AccountOptions;
use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $op = $this->input('operation');

        return [
            'operation_token' => ['required', 'uuid'],
            'operation' => ['required', Rule::in(['payment', 'write-off', 'refund', 'freeze', 'extend', 'transfer', 'upgrade', 'downgrade', 'cancel', 'delete', 'record-session', 'coupon', 'bill-amount'])],
            'coupon_code' => [Rule::requiredIf($op === 'coupon'), 'nullable', 'string', 'max:100'],
            'receipt_tax' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'lte:amount'],
            'amount' => [Rule::requiredIf(in_array($op, ['payment', 'write-off', 'refund'], true)), 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'],
            'date' => ['required', 'date_format:Y-m-d'],
            'payment_mode' => [Rule::requiredIf(in_array($op, ['payment', 'refund'], true)), 'nullable', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))],
            'note' => [Rule::requiredIf(in_array($op, ['write-off', 'cancel', 'delete', 'refund', 'freeze', 'extend', 'downgrade'], true)), 'nullable', 'string', 'max:3000'],
            'days' => [Rule::requiredIf(in_array($op, ['freeze', 'extend'], true)), 'nullable', 'integer', 'between:1,365'],
            'member_id' => [Rule::requiredIf($op === 'transfer'), 'nullable', 'integer', Rule::exists('enquiries', 'id')->whereIn('branch_id', app(BranchContext::class)->branches()->pluck('id')->all())],
            'plan_id' => [Rule::requiredIf(in_array($op, ['upgrade', 'downgrade'], true)), 'nullable', 'integer', Rule::exists('membership_plans', 'id')->where('gym_id', app(BranchContext::class)->gymOrFail()->id)->where(fn ($query) => app(BranchContext::class)->availableIn($query))->whereNull('deactivated_at')],
            'new_price' => [Rule::requiredIf(in_array($op, ['upgrade', 'downgrade', 'bill-amount'], true)), 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'fee' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'trainer_id' => [Rule::requiredIf($op === 'record-session'), 'nullable', 'integer'],
            'receipt_ids' => ['nullable', 'array', 'max:200'], 'receipt_ids.*' => ['integer'],
            'attended' => ['nullable', 'boolean'], 'activity' => ['nullable', 'string', 'max:255'],
        ];
    }
}
