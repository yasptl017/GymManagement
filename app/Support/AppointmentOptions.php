<?php

namespace App\Support;

/**
 * Choice lists for appointments. Keys are stored; labels are displayed.
 */
class AppointmentOptions
{
    /**
     * @var array<string, array<string, string>>
     */
    private const array OPTIONS = [
        'status' => [
            'open' => 'Open',
            'no_action' => 'No Action',
            'attended' => 'Attended',
            'no_show' => 'No Show',
            'cancelled' => 'Cancelled',
        ],
        'purpose' => [
            'meeting' => 'Meeting',
            'class' => 'Class',
            'diet_consultation' => 'Diet Consultation',
            'pt_session' => 'PT Session',
            'live_video_session' => 'Live Video Session',
            'telephonic' => 'Telephonic appointment',
            'therapy' => 'Therapy',
            'wellness_counselling' => 'Wellness Profile & Counselling',
            'fitness_test' => 'Fitness Test',
            'fitness_counselling' => 'Fitness Counselling',
            'steam_booking' => 'Steam Booking',
            'bmi_check' => 'BMI Check',
            'foot_reflexology' => 'Foot Reflexology',
            'gym_tour' => 'Tour (Gym Floor Tour)',
        ],
    ];

    /**
     * Badge colours for each status.
     *
     * @var array<string, string>
     */
    public const array STATUS_CLASSES = [
        'open' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'no_action' => 'bg-slate-100 text-slate-600 ring-slate-200',
        'attended' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'no_show' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'cancelled' => 'bg-rose-50 text-rose-600 ring-rose-200 line-through',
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
     * The display label of a stored value, or the value itself when it is unknown.
     */
    public static function label(string $list, ?string $value): ?string
    {
        return $value === null ? null : (self::OPTIONS[$list][$value] ?? $value);
    }
}
