<?php

namespace App\Support;

/**
 * Choice lists for the trainer form. Keys are stored; labels are displayed.
 */
class TrainerOptions
{
    /**
     * Shifts a trainer can work on one day.
     */
    public const int SHIFTS_PER_DAY = 3;

    /**
     * @var array<string, array<string, string>>
     */
    private const array OPTIONS = [
        'service_type' => ['both' => 'Both Online & Offline', 'online' => 'Only Online', 'offline' => 'Only Offline'],
        'employee_type' => [
            'head_trainer' => 'Head Trainer / Nutritionist',
            'personal_trainer' => 'Personal Trainer',
            'general_trainer' => 'General Trainer',
            'doctor' => 'Doctor',
            'zumba_instructor' => 'Zumba Instructor',
            'coach' => 'Coach',
            'nutritionist' => 'Nutritionist',
            'massage_therapist' => 'Massage Therapist',
            'fitness_manager' => 'Fitness Manager',
            'yoga_instructor' => 'Yoga Instructor',
            'dietitian' => 'Dietitian',
            'counsellor' => 'Counsellor',
            'dance_choreographer' => 'Dance Choreographer',
            'mma_professional' => 'MMA Professional',
            'music_instructor' => 'Music Instructor',
            'physiotherapy' => 'Physiotherapy',
            'psychology' => 'Psychology',
            'strength_conditioning_coach' => 'S & C Coach',
            'senior_head_coach' => 'Senior Head Coach',
            'lead_coach' => 'Lead Coach',
            'group_fitness_coach' => 'Group Fitness Coach',
            'postnatal_fitness_coach' => 'Postnatal Fitness Coach',
            'crossfit_coach' => 'CrossFit Coach',
            'pt_nutrition_coach' => 'Personal Training and Nutrition Coach',
            'pilates_teacher' => 'Pilates Teacher',
            'freelancer' => 'Freelancer',
        ],
        'day' => [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday',
        ],
    ];

    /**
     * Coach App permissions and whether each is on for a new trainer.
     *
     * @var array<string, array{label: string, default: bool}>
     */
    public const array APP_PERMISSIONS = [
        'allow_workout' => ['label' => 'Allow Workout in Coach App', 'default' => true],
        'allow_diet' => ['label' => 'Allow Diet in Coach App', 'default' => true],
        'allow_followups' => ['label' => 'Allow Followups in Coach App', 'default' => true],
        'allow_appointments' => ['label' => 'Allow Appointments in Coach App', 'default' => true],
        'assign_subscription' => ['label' => 'Assign Subscription', 'default' => false],
        'view_subscription' => ['label' => 'View Subscription', 'default' => false],
        'view_membership_plan' => ['label' => 'View Membership Plan', 'default' => false],
        'create_membership_plan' => ['label' => 'Create Membership Plan', 'default' => false],
        'view_programs' => ['label' => 'View Programs', 'default' => false],
        'create_programs' => ['label' => 'Create Programs', 'default' => false],
        'view_all_batches' => ['label' => 'View All Batches', 'default' => false],
        'view_self_batches' => ['label' => 'View Self Batches', 'default' => false],
        'create_self_batches' => ['label' => 'Create Self Batches', 'default' => false],
        'create_all_batches' => ['label' => 'Create All Batches', 'default' => false],
    ];

    /**
     * Permissions that switch on the matching "view" permission.
     *
     * @var array<string, string>
     */
    public const array PERMISSION_IMPLIES = [
        'assign_subscription' => 'view_subscription',
        'create_membership_plan' => 'view_membership_plan',
        'create_programs' => 'view_programs',
        'create_self_batches' => 'view_self_batches',
        'create_all_batches' => 'view_all_batches',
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
     * The display label for a stored value.
     */
    public static function label(string $list, ?string $key): ?string
    {
        return $key === null ? null : (self::OPTIONS[$list][$key] ?? $key);
    }

    /**
     * Coach App permissions for a new trainer.
     *
     * @return array<string, bool>
     */
    public static function defaultPermissions(): array
    {
        return array_map(fn (array $permission): bool => $permission['default'], self::APP_PERMISSIONS);
    }

    /**
     * Categories a trainer can train in; the same list members pick their interests from.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return EnquiryOptions::for('interest');
    }
}
