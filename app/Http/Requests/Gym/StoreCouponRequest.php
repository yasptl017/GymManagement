<?php

namespace App\Http\Requests\Gym;

use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\CouponOptions;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCouponRequest extends FormRequest
{
    /**
     * Fields that only apply to coupons with payment installments.
     *
     * @var list<string>
     */
    private const array INSTALLMENT_FIELDS = ['installment_count', 'installment_interval', 'installment_period', 'interest_rate'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Tidy the name and code before validation; codes are stored in capitals without spaces.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->filled('name') ? $this->string('name')->squish()->toString() : null,
            'code' => $this->filled('code') ? $this->string('code')->replaceMatches('/\s+/', '')->upper()->toString() : null,
            'member_code' => $this->filled('member_code') ? self::clientCode($this->string('member_code')->trim()->toString()) : null,
        ]);
    }

    /**
     * A member code as stored on the coupon: "enq-42", "42" or the old "CL-42" become "ENQ-000042".
     */
    private static function clientCode(string $code): string
    {
        $id = Enquiry::idFromCode((string) preg_replace('/^CL-/i', '', $code));

        return $id === null ? $code : Enquiry::codeFor($id);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $gym = app(BranchContext::class)->gym();
        $type = $this->string('type')->toString();
        $hasDiscount = in_array($type, [...CouponOptions::FLAT_TYPES, ...CouponOptions::PERCENTAGE_TYPES], true);
        $withoutInstallments = Rule::excludeIf(! in_array($type, CouponOptions::INSTALLMENT_TYPES, true));
        $money = ['nullable', 'numeric', 'min:0', 'max:9999999'];

        return [
            'name' => ['required', 'string', 'max:200'],
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons')->where('gym_id', $gym?->id)->ignore($this->route('coupon'))],
            'type' => ['required', Rule::in(CouponOptions::keys('type'))],
            'discount' => [
                Rule::excludeIf(! $hasDiscount), 'required', 'numeric', 'gt:0',
                in_array($type, CouponOptions::PERCENTAGE_TYPES, true) ? 'max:100' : 'max:9999999',
            ],
            'fitness_service' => ['nullable', 'prohibits:membership_plan_id', Rule::in(array_keys(CouponOptions::fitnessServices()))],
            'membership_plan_id' => ['nullable', 'integer', Rule::exists('membership_plans', 'id')->where('gym_id', $gym?->id)->where(fn ($query) => app(BranchContext::class)->availableIn($query))],
            'member_code' => ['nullable', 'string', 'max:32', function (string $attribute, mixed $value, Closure $fail): void {
                $id = is_string($value) ? Enquiry::idFromCode($value) : null;
                if ($id === null || ! Enquiry::query()->whereKey($id)->whereIn('branch_id', app(BranchContext::class)->branches()->pluck('id'))->exists()) {
                    $fail('No member has this code. Use the member code from their profile, e.g. ENQ-000042.');
                }
            }],
            'member_type' => ['required', Rule::in(CouponOptions::keys('member_type'))],
            'starts_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date', ...($this->filled('starts_on') ? ['after_or_equal:starts_on'] : [])],
            'max_redemptions' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_redemptions_per_member' => ['nullable', 'integer', 'min:1', 'max:1000000', ...($this->filled('max_redemptions') ? ['lte:max_redemptions'] : [])],
            'min_order' => $money,
            'max_order' => [...$money, ...($this->filled('min_order') ? ['gte:min_order'] : [])],
            'max_discount' => $money,
            'terms_and_conditions' => ['nullable', 'string', 'max:10000'],
            'installment_count' => [$withoutInstallments, 'required', 'integer', 'min:1', 'max:'.CouponOptions::MAX_INSTALLMENTS],
            'installment_interval' => [$withoutInstallments, 'required', 'integer', 'min:1', 'max:'.CouponOptions::MAX_INSTALLMENTS],
            'installment_period' => [$withoutInstallments, 'required', Rule::in(CouponOptions::keys('installment_period'))],
            'interest_rate' => [$withoutInstallments, 'required', 'numeric', 'min:0', 'max:100'],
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
            'name.required' => 'Please enter Coupon name.',
            'code.required' => 'Please enter Coupon code.',
            'code.regex' => 'The coupon code may only contain letters, numbers, dashes and underscores.',
            'code.unique' => 'You already have a coupon with this code.',
            'type.required' => 'Please select Coupon Type.',
            'discount.required' => 'Coupon Discount is mandatory.',
            'discount.max' => 'A percentage discount cannot be more than 100%.',
            'fitness_service.prohibits' => 'Choose either a fitness service or a membership, not both.',
            'membership_plan_id.exists' => 'Choose one of your membership plans.',
            'member_type.required' => 'Please select who can use this coupon.',
            'expires_on.after_or_equal' => 'The coupon expiry cannot be before its start date.',
            'max_redemptions_per_member.lte' => 'Redemptions per customer cannot be more than the total redemptions.',
            'max_order.gte' => 'The max order cannot be less than the min order.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'coupon name',
            'code' => 'coupon code',
            'type' => 'coupon type',
            'discount' => 'coupon discount',
            'membership_plan_id' => 'membership',
            'member_code' => 'member id',
            'starts_on' => 'coupon start date',
            'expires_on' => 'coupon expiry',
            'max_redemptions' => 'max redemptions',
            'max_redemptions_per_member' => 'max redemptions per customer',
            'installment_count' => 'no. of installments',
            'installment_interval' => 'intervals',
            'installment_period' => 'duration',
        ];
    }

    /**
     * The validated coupon as Coupon attributes; fields the type does not use are cleared.
     *
     * @return array<string, mixed>
     */
    public function couponAttributes(): array
    {
        return [
            ...array_fill_keys(self::INSTALLMENT_FIELDS, null),
            'discount' => 0,
            ...$this->validated(),
        ];
    }
}
