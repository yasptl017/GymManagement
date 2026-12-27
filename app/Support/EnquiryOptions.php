<?php

namespace App\Support;

/**
 * Choice lists for the enquiry form. Keys are stored; labels are displayed.
 * Add an entry here to offer a new option everywhere (form, validation, list).
 */
class EnquiryOptions
{
    /**
     * WhatsApp message templates: name => message. {name} and {gym} are filled in per recipient.
     *
     * @var array<string, string>
     */
    public const array WHATSAPP_TEMPLATES = [
        'Thank you for enquiring' => 'Hi {name}, thank you for your enquiry at {gym}. We would love to help you start your fitness journey. Reply to this message or call us to book a free trial.',
        'Follow up' => 'Hi {name}, just checking in from {gym}. Do you have any questions about our memberships? We are happy to help.',
        'Trial reminder' => 'Hi {name}, this is a reminder about your trial session at {gym}. Please carry comfortable clothes, shoes and a water bottle. See you soon!',
        'Special offer' => 'Hi {name}, {gym} has a special offer on memberships this week. Visit us or reply to this message to know more.',
        'Birthday wishes' => 'Happy birthday {name}! Everyone at {gym} wishes you a healthy and happy year ahead. Come celebrate with a great workout!',
        'Missed you' => 'Hi {name}, we tried reaching you from {gym}. Please let us know a good time to call you back.',
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private const array OPTIONS = [
        'gender' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'],
        'source_promotion' => [
            'unknown' => 'Unknown',
            'exterior_sign' => 'Exterior Sign',
            'media_article' => 'Media Article',
            'television' => 'Television',
            'promotions' => 'Promotions',
            'other' => 'Other',
            'app_lead' => 'Lead by APP',
            'google_ads' => 'Google Ads',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'word_of_mouth' => 'Word Of Mouth',
            'banner' => 'Banner',
            'walk_in' => 'Walk In',
            'member_referral' => 'Member Referral',
            'poster' => 'Poster',
            'sms' => 'SMS',
            'website' => 'Website',
            'flyers' => 'Flyers',
            'hoarding' => 'Hoarding',
            'just_dial' => 'Just Dial',
            'whatsapp_marketing' => 'WhatsApp Marketing',
            'reseller' => 'Reseller',
            'facebook_messenger' => 'Facebook Messenger',
            'outbound' => 'Outbound',
            'country_club' => 'Country Club',
            'passing_by' => 'Passing By',
            'hotel_guest' => 'Hotel Guest',
            'database_1' => 'Database 1',
            'database_2' => 'Database 2',
            'database_3' => 'Database 3',
            'database_4' => 'Database 4',
            'database_5' => 'Database 5',
            'message' => 'Message',
            'trial_passes' => 'Trial passes',
            'fitpass' => 'Fitpass',
            'enquiry_qr_or_link' => 'Enquiry QR or Link',
            'phone' => 'Phone',
            'facebook_lead' => 'Lead from Facebook',
            'coursetakers' => 'Coursetakers',
            'follow_up' => 'Follow Up',
            'incoming_call' => 'Incoming Call',
            'renewal' => 'Renewal',
            'sign_board' => 'Sign Board',
            'camp' => 'Camp',
            'swimming' => 'Swimming',
            'tenant' => 'Tenant',
        ],
        'source_enquiry' => [
            'unknown' => 'Unknown',
            'facebook_lead' => 'Lead from Facebook',
            'call' => 'Call',
            'whatsapp' => 'Whatsapp',
            'pos_referral' => 'POS Referral',
            'member_referral' => 'Member Referral',
            'walk_in' => 'Walk In',
            'telephonic' => 'Telephonic',
            'buddy_referral' => 'Buddy Referral',
            'trainer_referral' => 'Trainer Referral',
            'instagram' => 'Instagram',
            'interakt' => 'Interakt',
            'email_inquiry' => 'Email Inquiry',
            'meta_ads' => 'Lead from Meta',
            'facebook' => 'Facebook',
        ],
        'tag' => [
            'hot_lead' => 'Hot Lead', 'corporate' => 'Corporate', 'student' => 'Student', 'senior_citizen' => 'Senior Citizen',
            'couple' => 'Couple', 'family' => 'Family', 'women_only' => 'Women Only', 'vip' => 'VIP',
        ],
        'followup_stage' => [
            'tapped' => 'Tapped',
            'untapped' => 'Untapped',
            'call_not_connected' => 'Call not connected',
            'demo_scheduled' => 'Demo Scheduled',
            'demo_conducted' => 'Demo Conducted',
            'waiting_confirmation' => 'Waiting for Confirmation',
            'training_scheduled' => 'Training Scheduled',
            'training_conducted' => 'Training Conducted',
            'payment_received' => 'Payment Received',
        ],
        'followup_type' => [
            'enquiry' => 'Enquiry',
            'membership_renewal' => 'Membership Renewal',
            'irregular_member' => 'Irregular Member',
            'balance_due' => 'Balance due',
            'freeze' => 'Freeze',
            'assign_trial' => 'Assign Trial',
            'feedback' => 'Feedback',
            'measurement' => 'Measurement',
            'pt_renewal' => 'PT Renewal',
            'pt_trial' => 'PT Trial',
            'commitment' => 'Commitment',
            'anniversary' => 'Anniversary',
            'birthday' => 'Birthday',
            'referral' => 'Referral',
            'transfer' => 'Transfer',
            'upgrade' => 'Upgrade',
            'online_prospect' => 'Online Prospect (Non gym)',
            'online_training' => 'Online Training',
            'massage' => 'Massage',
            'trial_online_pt' => 'Trial Online PT',
            'trial_online_pt_feedback' => 'Trial Online PT Feedback',
            'nutrition' => 'Nutrition',
            'other' => 'Other',
            'ex_member' => 'Ex-Member',
            'ready_to_sign_up' => 'Ready To Sign Up',
            'fitness_test' => 'Fitness Test',
            'fitness_counselling' => 'Fitness Counselling',
            'nutrition_assessment' => 'Nutrition Assessment',
            'nutrition_appointment' => 'Nutrition Appointment',
            'steam_appointment' => 'Steam Appointment',
            'demo_scheduled' => 'Demo Scheduled',
            'demo_conducted' => 'Demo Conducted',
            'confirmation_calls' => 'Confirmation Calls',
            'gym_trial' => 'Gym/Studio Trial',
        ],
        'response' => [
            'follow_up_again' => 'Follow up Again',
            'successful' => 'Successful Follow up',
            'not_interested_high_price' => 'Not Interested - High Price',
            'not_interested_another_gym' => 'Not Interested - Joined Another Gym',
            'not_interested_wrong_number' => 'Not Interested - Wrong Number',
            'not_interested_relocated' => 'Not Interested - Relocated',
            'not_interested_other' => 'Not Interested - Other',
        ],
        'convertibility' => [
            'hot' => 'Hot',
            'warm' => 'Warm / Maybe',
            'cold' => 'Cold / Not so interested',
            'expected' => 'Expected',
            'successful' => 'Successful Follow up',
            'unpitched' => 'Unpitched',
        ],
        'contact_type' => ['phone' => 'Phone', 'in_person' => 'In Person', 'email' => 'Email', 'whatsapp' => 'Whatsapp', 'sms' => 'SMS'],
        'quick_message' => [
            'Not reachable' => 'Not reachable',
            'No answer' => 'No answer',
            'Waiting' => 'Waiting',
            'Busy' => 'Busy',
            'Incorrect' => 'Incorrect',
            'Interested' => 'Interested',
            'Switch Off' => 'Switch Off',
            'Call' => 'Call',
            'Joining Call' => 'Joining Call',
            'Courtesy Call' => 'Courtesy Call',
            'Call Again' => 'Call Again',
            'Demo Scheduled Waiting For Final Confirmation' => 'Demo Scheduled Waiting For Final Confirmation',
            'Demo Scheduled' => 'Demo Scheduled',
            'Inquired but did not ask for payment' => 'Inquired but did not ask for payment',
            'Inquired & Payment link sent or to be sent' => 'Inquired & Payment link sent or to be sent',
            'Call later same day or tomorrow or some other month' => 'Call later same day or tomorrow or some other month',
            'Costly Cannot afford' => 'Costly Cannot afford',
            'Phone Cut' => 'Phone Cut',
            'Half Call. Call again' => 'Half Call. Call again',
            'Not Interested' => 'Not Interested',
            'Inquired by mistake' => 'Inquired by mistake',
            'Joined Somewhere else' => 'Joined Somewhere else',
            'Other' => 'Other',
        ],
        'employment_status' => [
            'unknown' => 'Unknown',
            'student' => 'Student',
            'working' => 'Working',
            'not_working' => 'Not Working',
            'self_employed' => 'Self Employed',
            'house_wife' => 'House Wife',
        ],
        'interest' => [
            'weight_training' => 'Weight Training', 'yoga' => 'Yoga', 'cardio' => 'Cardio', 'cross_fit' => 'Cross-fit', 'zumba' => 'Zumba',
            'personal_training' => 'Personal Training / Nutrition', 'dance' => 'Dance', 'body_massage' => 'Body Massage', 'kick_boxing' => 'Kick Boxing',
            'calisthenics' => 'Calisthenics', 'hiit' => 'HIIT', 'strength_training' => 'Strength Training', 'mma' => 'MMA', 'group_activity' => 'Group Activity',
            'spinning' => 'Spinning', 'nutrition' => 'Nutrition', 'physiotherapy' => 'Physiotherapy', 'steam' => 'Steam', 'locker' => 'Locker',
            'boxing' => 'Boxing', 'sauna' => 'Sauna', 'free_body_weight' => 'Free Body Weight', 'pilates_group' => 'Pilates (Group)',
            'pilates_private' => 'Pilates (Private)', 'full_body_stretching' => 'Full Body Stretching', 'functional_training' => 'Functional Training',
            'fitness_program' => 'Fitness Program', 'tabata' => 'Tabata', 'strong_by_zumba' => 'Strong By Zumba',
            'core_and_functional_training' => 'Core And Functional Training', 'step_workout' => 'Step Workout', 'stamina' => 'Stamina',
        ],
        'status' => ['open' => 'Open', 'converted' => 'Closed', 'lost' => 'Not Interested'],
        'age_band' => ['18-24' => 'Age 18-24', '25-34' => 'Age 25-34', '35-44' => 'Age 35-44', '45-54' => 'Age 45-54', '55-64' => 'Age 55-64'],
    ];

    /**
     * Stages offered when an enquiry is first added.
     *
     * @var list<string>
     */
    public const array INITIAL_STAGES = ['tapped', 'untapped'];

    /**
     * Follow-up types offered when an enquiry is first added.
     *
     * @var list<string>
     */
    public const array INITIAL_FOLLOW_UP_TYPES = ['enquiry'];

    /**
     * Stages that mean the customer has a trial (demo or training) booked.
     *
     * @var list<string>
     */
    public const array TRIAL_STAGES = ['demo_scheduled', 'demo_conducted', 'training_scheduled', 'training_conducted'];

    /**
     * Stage changes offered in the list's row action menu.
     *
     * @var list<string>
     */
    public const array ROW_ACTION_STAGES = ['demo_scheduled', 'demo_conducted', 'waiting_confirmation', 'training_conducted', 'payment_received'];

    /**
     * A subset of a list, in the list's order.
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    public static function only(string $list, array $keys): array
    {
        return array_intersect_key(self::OPTIONS[$list], array_flip($keys));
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

    /**
     * The enquiry status implied by a follow-up's response and convertibility.
     */
    public static function statusFor(string $response, string $convertibility): string
    {
        return match (true) {
            $response === 'successful', $convertibility === 'successful' => 'converted',
            str_starts_with($response, 'not_interested') => 'lost',
            default => 'open',
        };
    }
}
