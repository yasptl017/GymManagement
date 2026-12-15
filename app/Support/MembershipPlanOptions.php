<?php

namespace App\Support;

/**
 * Choice lists for the membership plan form. Keys are stored; labels are displayed.
 */
class MembershipPlanOptions
{
    /**
     * The category whose plans can have trainers and personal training sessions.
     */
    public const string PersonalTrainingCategory = 'personal_training';

    /**
     * Default terms shown to customers when they pay in the app.
     */
    public const string DEFAULT_TERMS = "1. Membership rates can be revised by the management.\n2. No membership is refundable.";

    /**
     * @var array<string, array<string, string>>
     */
    private const array OPTIONS = [
        'tenure_unit' => ['month' => 'Months', 'year' => 'Years', 'day' => 'Days'],
        'appointment_type' => [
            'daily' => 'Daily',
            'alternate_day' => 'Alternate Day',
            'every_third_day' => 'Every Third Day',
            'once_a_week' => 'Once A Week',
            'one_time' => 'One Time',
        ],
    ];

    /**
     * Categories a plan can apply to; the same list members pick their interests from.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return EnquiryOptions::for('interest');
    }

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
     * The display label for a stored value.
     */
    public static function label(string $list, ?string $key): ?string
    {
        return $key === null ? null : (self::OPTIONS[$list][$key] ?? $key);
    }
}
