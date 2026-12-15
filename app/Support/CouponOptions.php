<?php

namespace App\Support;

/**
 * Choice lists for the coupon form. Keys are stored; labels are displayed.
 */
class CouponOptions
{
    /**
     * Coupon types that take a flat ₹ discount.
     *
     * @var list<string>
     */
    public const array FLAT_TYPES = ['flat', 'flat_installments'];

    /**
     * Coupon types that take a percentage discount.
     *
     * @var list<string>
     */
    public const array PERCENTAGE_TYPES = ['percentage', 'percentage_installments'];

    /**
     * Coupon types that let members pay in installments.
     *
     * @var list<string>
     */
    public const array INSTALLMENT_TYPES = ['installments', 'flat_installments', 'percentage_installments'];

    /**
     * The most installments, and the longest gap between them, a coupon can offer.
     */
    public const int MAX_INSTALLMENTS = 10;

    /**
     * @var array<string, array<string, string>>
     */
    private const array OPTIONS = [
        'type' => [
            'flat' => 'Flat Value',
            'percentage' => 'Percentage Discount',
            'installments' => 'Payment Installments',
            'flat_installments' => 'Flat Value & Payment Installments',
            'percentage_installments' => 'Percentage Discount & Payment Installments',
        ],
        'member_type' => [
            'new' => 'New Members',
            'existing' => 'Existing Members',
            'both' => 'Both',
        ],
        'installment_period' => [
            'month' => 'Month',
            'week' => 'Week',
            'year' => 'Year',
        ],
    ];

    /**
     * All options of a list, keyed by stored value.
     *
     * @return array<string, string>
     */
    public static function for(string $list): array
    {
        return self::OPTIONS[$list];
    }

    /**
     * The stored values of a list, for validation.
     *
     * @return list<string>
     */
    public static function keys(string $list): array
    {
        return array_keys(self::OPTIONS[$list]);
    }

    /**
     * The display label of a stored value, or null when it is unknown.
     */
    public static function label(string $list, ?string $value): ?string
    {
        return $value === null ? null : (self::OPTIONS[$list][$value] ?? null);
    }

    /**
     * The fitness services a coupon can be limited to; the same list as membership plan categories.
     *
     * @return array<string, string>
     */
    public static function fitnessServices(): array
    {
        return MembershipPlanOptions::categories();
    }
}
