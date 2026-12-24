<?php

namespace App\Http\Requests\Gym;

use App\Models\Batch;
use App\Models\Enquiry;
use App\Models\MembershipPlan;
use App\Support\AccountOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Quick Billing: assign a membership plan to an existing client, or to a new member added on the spot,
 * and record what they paid.
 */
class StoreQuickBillingRequest extends StoreQuickMemberRequest
{
    /**
     * Fields of the new member, validated with the Add Member rules when no existing client is chosen.
     *
     * @var list<string>
     */
    private const array MEMBER_FIELDS = [
        'branch_id', 'member_name', 'customer_email', 'mobile_withheld', 'country_code', 'mobile',
        'alternate_country_code', 'alternate_mobile', 'client_rep_id', 'gender', 'date_of_birth', 'enquiry_date',
        'source_promotion', 'member_status',
    ];

    /**
     * Normalise fields; a new member is always added as a new enquiry dated today.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'client_type' => $this->input('client_type') === 'existing' ? 'existing' : 'new',
            'member_status' => 'new_enquiry',
            'member_code' => $this->filled('member_code') ? $this->string('member_code')->trim()->toString() : null,
            'receipt_date' => $this->input('receipt_date') ?: $this->input('invoice_date'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $branchContext = $this->branchContext();
        $gymId = $branchContext->gym()?->id;
        $memberRules = collect(Arr::only(parent::rules(), self::MEMBER_FIELDS))
            ->map(fn (mixed $rules): array => ['exclude_unless:client_type,new', ...(is_array($rules) ? $rules : explode('|', $rules))])
            ->all();
        $money = ['numeric', 'decimal:0,2', 'min:0', 'max:9999999'];

        return [
            'client_type' => ['required', Rule::in(['existing', 'new'])],
            'member_code' => ['exclude_unless:client_type,existing', 'required', 'string', 'max:32'],
            ...$memberRules,

            'membership_plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'id')->where('gym_id', $gymId)->whereNull('deactivated_at')],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'selling_price' => ['nullable', ...$money],
            'tax_amount' => ['nullable', ...$money],
            'received_amount' => ['nullable', ...$money],
            'payment_mode' => [Rule::requiredIf(fn (): bool => (float) $this->input('received_amount') > 0), 'nullable', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))],
            'balance_due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
            'trainer_id' => ['nullable', 'integer', Rule::in($branchContext->trainers()->pluck('id')->all())],
            'sessions' => ['nullable', 'integer', 'between:0,9999'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'receipt_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:invoice_date'],
            'bill_rep_id' => ['required', 'integer', Rule::in($branchContext->employees()->pluck('id')->all())],
            'batch_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * Check the chosen client and batch belong to this gym.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->input('client_type') === 'existing' && $this->member() === null) {
                    $validator->errors()->add('member_code', 'No active client has this code. Use "Lookup member code" to find it.');

                    return;
                }

                $price = $this->sellingPrice();
                foreach (['received_amount' => 'The received amount cannot be more than the selling price.', 'tax_amount' => 'The tax cannot be more than the selling price.'] as $field => $message) {
                    if ((float) $this->input($field) > $price) {
                        $validator->errors()->add($field, $message);
                    }
                }

                if ($this->filled('batch_id')) {
                    $valid = Batch::query()->whereKey($this->integer('batch_id'))
                        ->where('branch_id', $this->billingBranchId())
                        ->whereNull('deactivated_at')
                        ->exists();

                    if (! $valid) {
                        $validator->errors()->add('batch_id', 'Choose an active batch of the member\'s branch.');
                    }
                }
            },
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
            ...parent::messages(),
            'member_code.required' => 'Enter the member code of the client, or add a new member.',
            'membership_plan_id.required' => 'Select the membership plan to assign.',
            'membership_plan_id.exists' => 'Choose one of your active membership plans.',
            'payment_mode.required' => 'Select how the amount was received.',
            'end_date.after_or_equal' => 'The end date cannot be before the start date.',
            'receipt_date.after_or_equal' => 'The receipt date cannot be before the invoice date.',
        ];
    }

    /**
     * The new member's details as enquiry attributes.
     *
     * @return array<string, mixed>
     */
    public function memberAttributes(): array
    {
        return Arr::only(parent::memberAttributes(), [
            'customer_first_name', 'customer_last_name', 'customer_email', 'mobile_withheld', 'country_code', 'mobile',
            'alternate_country_code', 'alternate_mobile', 'client_rep_id', 'gender', 'date_of_birth', 'enquiry_date',
            'source_promotion', 'source_enquiry', 'followup_stage',
        ]);
    }

    /**
     * The existing client chosen by code, if any.
     */
    public function member(): ?Enquiry
    {
        $id = Enquiry::idFromCode((string) $this->input('member_code'));

        return $id === null ? null : Enquiry::query()
            ->whereIn('branch_id', $this->branchContext()->branches()->pluck('id'))
            ->active()
            ->find($id);
    }

    /**
     * The branch the membership is sold at: the client's own branch, or the new member's.
     */
    public function billingBranchId(): int
    {
        return $this->input('client_type') === 'existing'
            ? (int) $this->member()?->branch_id
            : $this->integer('branch_id');
    }

    /**
     * What the membership is sold for: the price entered, or the plan's own price.
     */
    public function sellingPrice(): float
    {
        return $this->filled('selling_price') ? (float) $this->input('selling_price') : (float) $this->plan()->total_price;
    }

    public function plan(): MembershipPlan
    {
        return MembershipPlan::query()->findOrFail($this->integer('membership_plan_id'));
    }

    /**
     * The end date: as entered, or worked out from the plan's tenure.
     */
    public function endDate(): Carbon
    {
        if ($this->filled('end_date')) {
            return Carbon::parse($this->validated('end_date'));
        }

        $plan = $this->plan();
        $start = Carbon::parse($this->validated('start_date'));

        return match ($plan->tenure_unit) {
            'day' => $start->copy()->addDays(max(1, $plan->tenure) - 1),
            'year' => $start->copy()->addYearsNoOverflow($plan->tenure)->subDay(),
            default => $start->copy()->addMonthsNoOverflow($plan->tenure)->subDay(),
        };
    }
}
