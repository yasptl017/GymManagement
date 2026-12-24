<?php

namespace App\Http\Requests\Gym;

use App\Support\AccountOptions;
use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAccountExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'vendor_id' => ['nullable', 'integer', Rule::exists('account_vendors', 'id')->where('branch_id', $this->integer('branch_id'))],
            'title' => ['required', 'string', 'max:255'], 'expense_date' => ['required', 'date_format:Y-m-d'],
            'category' => ['required', Rule::in(array_keys(AccountOptions::CATEGORIES))],
            'payment_mode' => ['required', Rule::in(array_keys(AccountOptions::EXPENSE_PAYMENT_MODES))],
            'principal' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'tax' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'],
            'gst_number' => ['nullable', 'string', 'max:30'], 'note' => ['required', 'string', 'max:3000'],
        ];
    }
}
