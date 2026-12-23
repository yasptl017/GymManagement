<?php

namespace App\Support;

use App\Models\Branch;
use Illuminate\Http\Request;

class FitnessCenterOptions
{
    public const array PAGES = [
        'settings' => [
            'title' => 'Fitness Center Settings',
            'groups' => [
                'SMS Permissions' => [
                    'message_on_enquiry' => ['label' => 'Send Message On Enquiry', 'type' => 'boolean'],
                    'message_on_expiry' => ['label' => 'Send Message On Expiry', 'type' => 'boolean'],
                    'message_on_birthday' => ['label' => 'Send Message On Birthday', 'type' => 'boolean'],
                ],
                'Dashboard Permissions' => [
                    'email_on_bill' => ['label' => 'Email On Bill Generation', 'type' => 'boolean'],
                ],
                'App Permissions' => [
                    'show_live_traffic' => ['label' => 'Show Live Traffic', 'type' => 'boolean'],
                    'allow_diet_plan' => ['label' => 'Allow Diet Plan', 'type' => 'boolean'],
                    'allow_workout_plan' => ['label' => 'Allow Workout Plan', 'type' => 'boolean'],
                    'allow_cardio_plan' => ['label' => 'Allow Cardio Plan', 'type' => 'boolean'],
                ],
                'Freeze Memberships' => [
                    'freeze_memberships' => ['label' => 'Freeze Memberships With Freeze Days Max Limit', 'type' => 'boolean', 'control' => 'radio'],
                    'freeze_max_days' => ['label' => 'Freeze Days Max Limit', 'type' => 'number', 'min' => 0, 'max' => 365],
                ],
                'Multi Centre Sessions' => [
                    'multi_center_sessions' => ['label' => 'Multi Centre Sessions Accessibility', 'type' => 'boolean', 'control' => 'radio'],
                ],
                'Biometric' => [
                    'block_balance' => ['label' => 'Deactivate Member From Device On Balance', 'type' => 'boolean'],
                    'block_expired' => ['label' => 'Deactivate Member From Device On Expiry', 'type' => 'boolean'],
                    'has_biometric' => ['label' => 'Does Fitness Center Has ESSL Biometric Device', 'type' => 'boolean'],
                    'device_server' => ['label' => 'Select Biometric Device', 'type' => 'select', 'options' => ['epush' => 'EPUSH SERVER', 'etime' => 'ETIME SERVER']],
                    'serial_number' => ['label' => 'Biometric Serial Number', 'type' => 'text'],
                    'serial_number_two' => ['label' => 'Biometric Serial Number Two', 'type' => 'text'],
                    'block_pt_expired' => ['label' => 'Block Users On Expiry Of PT Memberships', 'type' => 'boolean'],
                    'email_alerts' => ['label' => 'Email alert for biometric operations', 'type' => 'boolean', 'control' => 'radio'],
                    'alert_email' => ['label' => 'Automatic Biometric Jobs Email Alert', 'type' => 'email'],
                ],
                'Vital Device Settings' => [
                    'vital_block_pt' => ['label' => 'Block PT', 'type' => 'boolean'],
                    'has_vital' => ['label' => 'Has Vital Systems Door Open System', 'type' => 'boolean'],
                    'vital_device_id' => ['label' => 'Vital Device ID', 'type' => 'text'],
                    'vital_mqtt_id' => ['label' => 'Vital MQTT Client ID', 'type' => 'text'],
                    'vital_message' => ['label' => 'Vital Display Message', 'type' => 'text'],
                    'vital_ou_id' => ['label' => 'Vital OU ID', 'type' => 'text'],
                    'vital_device_id_two' => ['label' => 'Vital Device ID Two', 'type' => 'text'],
                    'vital_mqtt_id_two' => ['label' => 'Vital MQTT Client ID Two', 'type' => 'text'],
                    'vital_message_two' => ['label' => 'Vital Display Message Two', 'type' => 'text'],
                    'vital_ou_id_two' => ['label' => 'Vital OU ID Two', 'type' => 'text'],
                ],
                'Links' => [
                    'website_url' => ['label' => 'Website URL', 'type' => 'url'],
                    'web_app_url' => ['label' => 'Web App URL', 'type' => 'url'],
                    'android_app_url' => ['label' => 'Android App URL', 'type' => 'url'],
                    'ios_app_url' => ['label' => 'iOS App URL', 'type' => 'url'],
                ],
                'Data Export' => [
                    'export_email' => ['label' => 'Send Data Export Emails', 'type' => 'email'],
                ],
                'Class Limiter' => [
                    'class_limiter' => ['label' => 'Show Class Limiter', 'type' => 'boolean'],
                ],
                'Auto Approve' => [
                    'auto_approve_challenges' => ['label' => 'Auto Approve (Challenge Posts)', 'type' => 'boolean'],
                    'auto_approve_community' => ['label' => 'Auto Approve (Community Posts)', 'type' => 'boolean'],
                ],
                'Dashboard Homepage Design' => [
                    'dashboard_design' => ['label' => 'Dashboard Homepage Design', 'type' => 'select', 'options' => [
                        'A' => 'A - Old UI / Default UI', 'H' => 'H - Old UI with Missed Follow-ups', 'B' => 'B - New UI',
                        'C' => 'C - New UI with Summaries', 'D' => 'D - New UI with Summaries Type 2',
                        'E' => 'E - UI with Enquiry / Tasks / Transaction / Follow-up', 'F' => 'F - UI with Prospects / Trials / Paid Clients',
                        'G' => 'G - Pilates UI', 'I' => 'I - New Dashboard Design',
                    ]],
                    'left_align_menu' => ['label' => 'Left Align the menu bar', 'type' => 'boolean', 'control' => 'radio'],
                ],
                'Check(IN/Out) Search By' => [
                    'checkin_search' => ['label' => 'Check(IN/Out) Search By', 'type' => 'select', 'options' => ['reference' => 'Reference Number', 'mobile' => 'Mobile Number', 'email' => 'Email', 'member_code' => 'Member Code']],
                ],
                'Add Subscription Settings' => [
                    'renew_until_today' => ['label' => 'Allow Renewal Until Today', 'type' => 'boolean'],
                ],
                'Cancel/Reject/Delete PT Request Access' => [
                    'pt_cancel_access' => ['label' => 'Cancel/Reject/Delete PT Request Access', 'type' => 'boolean', 'control' => 'radio'],
                    'pt_cancel_roles' => ['label' => 'Roles Allowed', 'type' => 'multiselect', 'default' => ['owner'], 'options' => [
                        'head_trainer' => 'Head Trainer', 'personal_trainer' => 'Personal Trainer', 'general_trainer' => 'General Trainer',
                        'senior_head_coach' => 'Senior Head Coach', 'lead_coach' => 'Lead Coach', 'group_fitness_coach' => 'Group Fitness Coach',
                        'postnatal_coach' => 'Postnatal Fitness Coach', 'crossfit_coach' => 'CrossFit Coach',
                        'pt_nutrition_coach' => 'Personal Training & Nutrition Coach', 'pilates_teacher' => 'Pilates Teacher',
                        'freelancer' => 'Freelancer', 'owner' => 'Owner', 'floor_manager' => 'Floor Manager / Fitness Manager',
                        'sales' => 'Sales', 'support_staff' => 'Support Staff / Helper', 'front_desk' => 'Front Desk Executive',
                        'manager' => 'Manager / General Manager', 'sales_manager' => 'Sales Manager', 'admin' => 'Admin', 'hr' => 'HR',
                    ]],
                ],
                'Enrollment Terms' => [
                    'enrollment_terms' => ['label' => 'Enrollment Terms', 'type' => 'textarea'],
                ],
                'Membership Upgrade' => [
                    'membership_upgrade_days' => ['label' => 'Block Membership Upgrade After no of Days', 'type' => 'number', 'min' => 0, 'max' => 365],
                ],
                'Push Notification to all Coaches' => [
                    'coach_notifications' => ['label' => 'Notify all coaches about', 'type' => 'multiselect', 'options' => [
                        'class_booked' => 'Class Booked', 'class_cancelled' => 'Class Cancelled', 'waiting_list' => 'Waiting List',
                        'freezed_subscription' => 'Freezed Subscription', 'app_payment' => 'Make Payment via APP',
                    ]],
                ],
                'Exercise' => [
                    'only_custom_exercises' => ['label' => 'Show Only Custom Exercise', 'type' => 'boolean'],
                    'share_custom_exercises' => ['label' => 'Share Custom Exercise', 'type' => 'boolean'],
                ],
                'Exercise Display Type' => [
                    'coach_anatomy' => ['label' => 'Coach: Anatomy', 'type' => 'boolean'],
                    'coach_youtube' => ['label' => 'Coach: YouTube', 'type' => 'boolean'],
                    'coach_gif' => ['label' => 'Coach: Gif', 'type' => 'boolean'],
                    'customer_anatomy' => ['label' => 'Customer: Anatomy', 'type' => 'boolean'],
                    'customer_youtube' => ['label' => 'Customer: YouTube', 'type' => 'boolean'],
                    'customer_gif' => ['label' => 'Customer: Gif', 'type' => 'boolean'],
                ],
            ],
        ],
        'invoice-settings' => [
            'title' => 'Fitness Center Invoice Settings',
            'groups' => [
                'Invoice Settings' => [
                    'invoice_type' => ['label' => 'Invoice Type', 'type' => 'select', 'control' => 'radio', 'options' => ['automatic' => 'Automatic', 'manual' => 'Manual']],
                    'invoice_start' => ['label' => 'Invoice Starting Number', 'type' => 'number', 'min' => 1, 'max' => 999999999],
                    'invoice_width' => ['label' => 'Invoice Width of numeric part', 'type' => 'number', 'min' => 1, 'max' => 12],
                    'invoice_zero' => ['label' => 'Invoice Prefill with zero', 'type' => 'boolean'],
                    'invoice_from' => ['label' => 'Invoice Applicable From', 'type' => 'date', 'required' => true],
                    'invoice_restart' => ['label' => 'Invoice Restart Number Every', 'type' => 'select', 'control' => 'radio', 'options' => ['year' => 'Year', 'month' => 'Month']],
                    'invoice_prefix' => ['label' => 'Invoice Prefix', 'type' => 'text', 'placeholder' => 'e.g. YDL/'],
                    'invoice_suffix' => ['label' => 'Invoice Suffix', 'type' => 'text', 'placeholder' => 'e.g. /19-20'],
                ],
                'Receipt Settings' => [
                    'receipt_type' => ['label' => 'Receipt Type', 'type' => 'select', 'control' => 'radio', 'options' => ['automatic' => 'Automatic', 'manual' => 'Manual']],
                    'receipt_start' => ['label' => 'Receipt Starting Number', 'type' => 'number', 'min' => 1, 'max' => 999999999],
                    'receipt_width' => ['label' => 'Receipt Width of numeric part', 'type' => 'number', 'min' => 1, 'max' => 12],
                    'receipt_zero' => ['label' => 'Receipt Prefill with zero', 'type' => 'boolean'],
                    'receipt_from' => ['label' => 'Receipt Applicable From', 'type' => 'date', 'required' => true],
                    'receipt_restart' => ['label' => 'Receipt Restart Number Every', 'type' => 'select', 'control' => 'radio', 'options' => ['year' => 'Year', 'month' => 'Month']],
                    'receipt_prefix' => ['label' => 'Receipt Prefix', 'type' => 'text', 'placeholder' => 'e.g. YDL/'],
                    'receipt_suffix' => ['label' => 'Receipt Suffix', 'type' => 'text', 'placeholder' => 'e.g. /19-20'],
                ],
            ],
        ],
        'extended-biometric-manager' => [
            'title' => 'Extended Biometric Manager',
            'groups' => [
                'Extended Biometric Settings' => [
                    'block_expired' => ['label' => 'Block Expired Memberships', 'type' => 'boolean'],
                    'attendance_mode' => ['label' => 'Biometric Attendance Mode', 'type' => 'select', 'options' => ['alternate' => 'Alternate', 'direction' => 'System Direction']],
                    'block_balance' => ['label' => 'Block Balance Due', 'type' => 'boolean'],
                    'block_frozen' => ['label' => 'Block Frozen Subscriptions', 'type' => 'boolean'],
                    'record_checkout' => ['label' => 'Record Customer Checkout', 'type' => 'boolean'],
                    'single_staff_checkin' => ['label' => 'Single Staff Check-In', 'type' => 'boolean'],
                    'single_trainer_checkin' => ['label' => 'Single Trainer Check-In', 'type' => 'boolean'],
                    'allow_pt' => ['label' => 'Allow PT Membership Access', 'type' => 'boolean'],
                    'checkout_minutes' => ['label' => 'Default Customer Checkout Time (Minutes)', 'type' => 'number', 'min' => 1, 'max' => 1440],
                    'alert_email' => ['label' => 'Device Operations Email Alert', 'type' => 'email'],
                ],
            ],
        ],
        'dlt-otp-manager' => [
            'title' => 'Fitness Center DLT OTP Manager',
            'groups' => [
                'DLT & Vendor' => [
                    'operator' => ['label' => 'DLT Operator', 'type' => 'select', 'options' => ['vodafone' => '*** (RECOMMENDED) VIL POWER - VODAFONE IDEA DLT', 'airtel' => 'AIRTEL DLT', 'bsnl' => 'BSNL DLT', 'mtnl' => 'MTNL DLT', 'jio' => 'TRUE CONNECT - JIO DLT', 'tata' => 'TATA DLT', 'videocon' => 'SMART PING - VIDEOCON DLT']],
                    'principal_entity_id' => ['label' => 'DLT Principal Entity ID', 'type' => 'text'],
                    'sms_header_id' => ['label' => 'DLT SMS Header ID', 'type' => 'text'],
                    'sms_template_id' => ['label' => 'DLT SMS Template ID', 'type' => 'text'],
                    'vendor_template_id' => ['label' => 'Vendor OTP Template ID', 'type' => 'text'],
                    'vendor_auth_api_key' => ['label' => 'Vendor Auth API Key', 'type' => 'password'],
                    'sender_id' => ['label' => 'DLT Sender ID', 'type' => 'text', 'required' => true],
                ],
                'Apps & OTP' => [
                    'customer_app_name' => ['label' => 'Customer App Name', 'type' => 'text'],
                    'customer_app_hash' => ['label' => 'Customer App 11 Character Hash', 'type' => 'text'],
                    'trainer_app_name' => ['label' => 'Trainer App Name', 'type' => 'text'],
                    'trainer_app_hash' => ['label' => 'Trainer App 11 Character Hash', 'type' => 'text'],
                    'otp_length' => ['label' => 'OTP Length', 'type' => 'number', 'min' => 4, 'max' => 8],
                    'otp_expiry_minutes' => ['label' => 'OTP Expiry Time (Minutes)', 'type' => 'number', 'min' => 1, 'max' => 30],
                    'otp_message' => ['label' => 'DLT OTP Message', 'type' => 'textarea', 'required' => true],
                    'whatsapp_otp' => ['label' => 'Enable WhatsApp OTP', 'type' => 'boolean'],
                    'firebase' => ['label' => 'Firebase', 'type' => 'boolean'],
                    'truecaller' => ['label' => 'Truecaller', 'type' => 'boolean'],
                    'international_otp' => ['label' => 'International OTP', 'type' => 'boolean'],
                ],
            ],
        ],
        'email-manager' => [
            'title' => 'Fitness Center Email Manager',
            'groups' => [
                'Email Configuration' => [
                    'hostname' => ['label' => 'HOSTNAME', 'type' => 'text'],
                    'port' => ['label' => 'PORT', 'type' => 'number', 'min' => 1, 'max' => 65535],
                    'security' => ['label' => 'EMAIL SECURITY', 'type' => 'select', 'options' => ['ssl' => 'SSL (465)', 'tls' => 'TLS (587)']],
                    'username' => ['label' => 'SENDER MAIL', 'type' => 'email'],
                    'smtp_password' => ['label' => 'SENDER PASSWORD', 'type' => 'password'],
                    'sender_name' => ['label' => 'SENDER NAME', 'type' => 'text'],
                ],
            ],
        ],
        'currency' => [
            'title' => 'Currency Setting',
            'groups' => [
                'Currency & Tax' => [
                    'currency' => ['label' => 'Currency', 'type' => 'select', 'options' => [
                        'INR' => 'Default (₹)', 'USD' => 'US (USD) ( $ )', 'CHF' => 'SWISS (CHF)', 'EUR' => 'EURO (EUR) ( € )', 'AED' => 'UAE (AED)',
                        'SCR' => 'Seychelles (SCR)', 'KWD' => 'Kuwait (KWD) ( KD )', 'MAD' => 'Moroccan (MAD)', 'OMR' => 'Oman Rial (OMR)',
                        'QAR' => 'Qatari riyal (QAR)', 'PKR' => 'Pakistan (PKR) ( ₨ )', 'LBP' => 'Lebanon (LBP)', 'SGD' => 'Singapore (SGD) ( $ )',
                        'SAR' => 'Saudi Riyal (SAR)', 'THB' => 'Thailand (THB) ( ฿ )', 'BHD' => 'Bahraini (BHD)', 'MYR' => 'Malaysian ringgit (MYR) ( RM )',
                        'GBP' => 'London (GBP) ( £ )', 'NPR' => 'Nepal (NPR)', 'PHP' => 'Philippines (PHP) ( ₱ )', 'CDF' => 'Congo (CDF) ( FC )',
                        'DZD' => 'Algerian Dinar (DZD)', 'MZN' => 'Mozambique (MZN) ( MT )', 'KES' => 'Kenya (KES) ( KSh )',
                        'BDT' => 'Bangladesh (BDT) ( ৳ )', 'MUR' => 'Mauritius (MUR) ( Rs )',
                    ]],
                    'tax_name' => ['label' => 'Tax Name', 'type' => 'text'],
                ],
            ],
        ],
    ];

    public const array ANNOUNCEMENTS = ['holidays' => 'Fitness Center Holiday', 'notices' => 'Notices', 'rules' => 'Rules'];

    /** Steps of the add / edit fitness center wizard. */
    public const array CENTER_STEPS = [1 => 'Basic Information', 2 => 'Address & Location', 3 => 'Timings & Holiday', 4 => 'Billing Information'];

    public const array CATEGORIES = [
        'Weight Training', 'Yoga', 'Cardio', 'Cross-fit', 'Zumba', 'Personal Training / Nutrition', 'Dance', 'Body Massage',
        'Kick Boxing', 'Calisthenics', 'HIIT', 'Strength Training', 'MMA', 'Group Activity', 'Spinning', 'Nutrition',
        'Physiotherapy', 'Steam', 'Locker', 'Boxing', 'Sauna', 'Free Body Weight', 'Pilates (Group)', 'Pilates (Private)',
    ];

    public const array CUSTOM_CATEGORIES = [
        'Full Body Stretching', 'Functional Training', 'Fitness Program', 'Tabata', 'Strong By Zumba',
        'Core And Functional Training', 'Step Workout', 'Stamina',
    ];

    public const array FACILITIES = [
        'Locker', 'Shower', 'Training', 'Steam', 'Sauna', 'Valet Parking', 'Wifi', 'Cafe', 'Toilet', 'Biometric',
        'Changing Room', 'Pantry', 'Separate weight loss', 'Cardio Training area', 'Fat Loss', 'Weight Loss', 'Weight Gain',
        'Cardio', 'Strength Training', 'Natural Bodybuilding', 'Injury Rehab', 'Weight Training', 'Crossfit Workout',
        'Calisthenics', 'Special Population Training', 'Nutrition Counselling', 'Transformation Plans',
    ];

    public const array DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public const int SESSIONS = 3;

    public const array SESSION_GENDERS = ['unisex' => 'Unisex', 'men' => 'Men', 'women' => 'Women'];

    /** @return array<string, array{label: string, type: string, options?: array<string, string>, min?: int, max?: int, control?: string, required?: bool, placeholder?: string, default?: list<string>}> */
    public static function fields(string $page): array
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        return array_merge(...array_values(self::PAGES[$page]['groups']));
    }

    /** @return array<string, mixed> */
    public static function defaults(string $page): array
    {
        $defaults = [];
        foreach (self::fields($page) as $name => $field) {
            $defaults[$name] = match ($field['type']) {
                'boolean' => false,
                'multiselect' => $field['default'] ?? [],
                'select' => array_key_first($field['options']),
                'number' => $field['min'],
                default => null,
            };
        }

        return array_replace($defaults, match ($page) {
            'currency' => ['currency' => 'INR', 'tax_name' => 'GST'],
            'email-manager' => ['port' => 587, 'security' => 'tls'],
            'dlt-otp-manager' => ['otp_length' => 6, 'otp_expiry_minutes' => 10],
            'invoice-settings' => ['invoice_width' => 5, 'receipt_width' => 5],
            'extended-biometric-manager' => ['checkout_minutes' => 90],
            default => [],
        });
    }

    public static function branch(Request $request, BranchContext $context): ?Branch
    {
        if ($request->filled('branch_id')) {
            return $context->gymOrFail()->branches()->findOrFail($request->integer('branch_id'));
        }

        return $context->selected() ?? $context->branches()->first();
    }
}
