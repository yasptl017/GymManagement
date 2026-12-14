<?php

namespace App\Support;

/**
 * Choice lists for the enquiry form. Keys are stored; labels are displayed.
 * Add an entry here to offer a new option everywhere (form, validation, list).
 */
class EnquiryOptions
{
    /**
     * @var array<string, array<string, string>>
     */
    private const array OPTIONS = [
        'gender' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'],
        'source_promotion' => [
            'walk_in' => 'Walk-in', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'google' => 'Google Search',
            'newspaper' => 'Newspaper', 'hoarding' => 'Hoarding / Banner', 'pamphlet' => 'Pamphlet',
            'referral' => 'Referral', 'website' => 'Website', 'other' => 'Other',
        ],
        'source_enquiry' => [
            'walk_in' => 'Walk-in', 'phone_call' => 'Phone Call', 'whatsapp' => 'WhatsApp',
            'website' => 'Website', 'social_media' => 'Social Media', 'email' => 'Email',
        ],
        'tag' => [
            'hot_lead' => 'Hot Lead', 'corporate' => 'Corporate', 'student' => 'Student', 'senior_citizen' => 'Senior Citizen',
            'couple' => 'Couple', 'family' => 'Family', 'women_only' => 'Women Only', 'vip' => 'VIP',
        ],
        'followup_stage' => [
            'new' => 'New', 'contacted' => 'Contacted', 'trial_scheduled' => 'Trial Scheduled', 'trial_done' => 'Trial Done',
            'negotiation' => 'Negotiation', 'converted' => 'Converted', 'lost' => 'Lost',
        ],
        'followup_type' => [
            'enquiry' => 'Enquiry Follow-up', 'trial' => 'Trial Follow-up', 'payment' => 'Payment Follow-up', 'feedback' => 'Feedback',
        ],
        'response' => [
            'interested' => 'Interested', 'will_visit' => 'Will Visit', 'call_back' => 'Call Back Later',
            'thinking' => 'Thinking About It', 'not_interested' => 'Not Interested', 'not_reachable' => 'Not Reachable',
        ],
        'convertibility' => ['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold'],
        'contact_type' => [
            'call' => 'Phone Call', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email', 'visit' => 'In-person Visit',
        ],
        'employment_status' => [
            'employed' => 'Employed', 'self_employed' => 'Self-employed', 'business' => 'Business Owner', 'student' => 'Student',
            'homemaker' => 'Homemaker', 'retired' => 'Retired', 'unemployed' => 'Unemployed',
        ],
        'interest' => ['weight_training' => 'Weight Training', 'personal_training' => 'Personal Training / Nutrition'],
        'relation' => [
            'father' => 'Father', 'mother' => 'Mother', 'spouse' => 'Spouse', 'sibling' => 'Sibling',
            'friend' => 'Friend', 'relative' => 'Relative', 'other' => 'Other',
        ],
        'status' => ['open' => 'Open', 'converted' => 'Converted', 'lost' => 'Lost'],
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
}
