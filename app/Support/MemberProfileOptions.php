<?php

namespace App\Support;

/**
 * Lists used by the member profile page.
 */
class MemberProfileOptions
{
    /**
     * Tabs of the profile, in the old site's order.
     *
     * @var array<string, string>
     */
    public const array TABS = [
        'information' => 'Information',
        'subscriptions' => 'Subscriptions',
        'attendance' => 'Attendance',
        'workout' => 'Workout',
        'follow-ups' => 'Follow Up History',
        'documents' => 'Client Document',
        'referrals' => 'Client Referrals',
        'challenges' => 'Participated Challenges',
        'feedback' => 'Feedback',
    ];

    /**
     * The days of a member's weekly workout routine.
     *
     * @var array<string, string>
     */
    public const array WEEKDAYS = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday'];

    /** Most exercises a member's routine may hold on one day. */
    public const int MAX_EXERCISES_PER_DAY = 30;

    /**
     * The medical questionnaire, answered Yes or No.
     *
     * @var array<string, string>
     */
    public const array MEDICAL_QUESTIONS = [
        'heart_condition' => 'Does s/he have a heart condition?',
        'diabetes' => 'Does s/he have Diabetes?',
        'chest_pain' => 'Does s/he ever experience pain in the chest when exercising or resting?',
        'dizziness' => 'Does s/he ever feel faint or have dizzy spells?',
        'joint_pain' => 'Does s/he have back pain or joint pains?',
        'asthma' => 'Does s/he have Asthma?',
        'medications' => 'Is s/he taking any medications?',
        'surgery' => 'Has s/he had any surgery that may affect physical activity?',
        'injury' => 'Does s/he have an injury or a reason to change the exercise regime?',
        'pregnant' => 'Is she pregnant, or has she given birth in the past 7 weeks?',
        'allergies' => 'Does s/he have any allergies?',
        'no_problem' => 'S/he does not have any medical problem.',
    ];

    /**
     * Who an emergency contact is to the member.
     *
     * @var array<string, string>
     */
    public const array RELATIONS = [
        'father' => 'Father', 'mother' => 'Mother', 'spouse' => 'Spouse', 'sibling' => 'Sibling',
        'friend' => 'Friend', 'guardian' => 'Guardian', 'other' => 'Other',
    ];

    /**
     * Operations on the member's biometric user, and the status each leaves them in.
     *
     * @var array<string, array{label: string, status: string}>
     */
    public const array BIOMETRIC_ACTIONS = [
        'add' => ['label' => 'Add User', 'status' => 'added'],
        'readd' => ['label' => 'Re-Add User', 'status' => 'added'],
        'unblock' => ['label' => 'Unblock User', 'status' => 'added'],
        'block' => ['label' => 'Block User', 'status' => 'blocked'],
    ];

    /**
     * Labels of the biometric status shown on the profile.
     *
     * @var array<string, string>
     */
    /**
     * Kinds of client document, as the reference panel lists them.
     *
     * @var array<string, string>
     */
    public const array DOCUMENT_TYPES = [
        'pan' => 'PAN', 'aadhaar' => 'AADHAAR', 'voting' => 'VOTING', 'ration' => 'RATION', 'license' => 'LICENSE', 'medical' => 'MEDICAL',
        'kyc' => 'KYC', 'passport' => 'PASSPORT', 'fitness' => 'CLIENT FITNESS DOCUMENTS', 'legal_id' => 'LEGAL ID',
    ];

    public const array BIOMETRIC_STATUSES = ['added' => 'Biometric Added', 'blocked' => 'Biometric Blocked', 'expired' => 'Biometric Blocked (Membership Expired)'];

    /** Largest member photo, in kilobytes. */
    public const int PHOTO_MAX_KB = 4096;

    /** Largest client document, in kilobytes. */
    public const int DOCUMENT_MAX_KB = 10240;

    /** File types a client document may be. */
    public const string DOCUMENT_MIMES = 'pdf,jpg,jpeg,png,webp,doc,docx';
}
