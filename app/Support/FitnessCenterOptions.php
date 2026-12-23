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
                'Permissions' => [
                    'message_on_enquiry' => ['label' => 'Send Message On Enquiry', 'type' => 'boolean'],
                    'message_on_expiry' => ['label' => 'Send Message On Expiry', 'type' => 'boolean'],
                    'message_on_birthday' => ['label' => 'Send Message On Birthday', 'type' => 'boolean'],
                    'email_on_bill' => ['label' => 'Email On Bill Generation', 'type' => 'boolean'],
                    'show_live_traffic' => ['label' => 'Show Live Traffic', 'type' => 'boolean'],
                    'allow_diet_plan' => ['label' => 'Allow Diet Plan', 'type' => 'boolean'],
                    'allow_workout_plan' => ['label' => 'Allow Workout Plan', 'type' => 'boolean'],
                    'allow_cardio_plan' => ['label' => 'Allow Cardio Plan', 'type' => 'boolean'],
                ],
                'Memberships & Classes' => [
                    'freeze_memberships' => ['label' => 'Freeze Memberships', 'type' => 'boolean'],
                    'freeze_max_days' => ['label' => 'Maximum Freeze Days', 'type' => 'number', 'min' => 0, 'max' => 365],
                    'multi_center_sessions' => ['label' => 'Multi Centre Sessions Accessibility', 'type' => 'boolean'],
                    'class_limiter' => ['label' => 'Show Class Limiter', 'type' => 'boolean'],
                    'auto_approve_challenges' => ['label' => 'Auto Approve Challenge Posts', 'type' => 'boolean'],
                    'auto_approve_community' => ['label' => 'Auto Approve Community Posts', 'type' => 'boolean'],
                    'renew_until_today' => ['label' => 'Allow Renewal Until Today', 'type' => 'boolean'],
                    'membership_upgrade_days' => ['label' => 'Block Membership Upgrade After Days', 'type' => 'number', 'min' => 0, 'max' => 365],
                ],
                'Links' => [
                    'website_url' => ['label' => 'Website URL', 'type' => 'url'],
                    'web_app_url' => ['label' => 'Web App URL', 'type' => 'url'],
                    'android_app_url' => ['label' => 'Android App URL', 'type' => 'url'],
                    'ios_app_url' => ['label' => 'iOS App URL', 'type' => 'url'],
                    'export_email' => ['label' => 'Send Data Export Emails To', 'type' => 'email'],
                ],
                'Dashboard & Exercises' => [
                    'checkin_search' => ['label' => 'Check-In / Out Search By', 'type' => 'select', 'options' => ['reference' => 'Reference Number', 'mobile' => 'Mobile Number', 'email' => 'Email', 'member_code' => 'Member Code']],
                    'only_custom_exercises' => ['label' => 'Show Only Custom Exercise', 'type' => 'boolean'],
                    'share_custom_exercises' => ['label' => 'Share Custom Exercise', 'type' => 'boolean'],
                    'coach_anatomy' => ['label' => 'Coach: Anatomy', 'type' => 'boolean'],
                    'coach_youtube' => ['label' => 'Coach: YouTube', 'type' => 'boolean'],
                    'coach_gif' => ['label' => 'Coach: GIF', 'type' => 'boolean'],
                    'customer_anatomy' => ['label' => 'Customer: Anatomy', 'type' => 'boolean'],
                    'customer_youtube' => ['label' => 'Customer: YouTube', 'type' => 'boolean'],
                    'customer_gif' => ['label' => 'Customer: GIF', 'type' => 'boolean'],
                    'enrollment_terms' => ['label' => 'Enrollment Terms', 'type' => 'textarea'],
                ],
            ],
        ],
        'invoice-settings' => [
            'title' => 'Fitness Center Invoice Settings',
            'groups' => [
                'Invoice Settings' => [
                    'invoice_type' => ['label' => 'Invoice Type', 'type' => 'select', 'options' => ['automatic' => 'Automatic', 'manual' => 'Manual']],
                    'invoice_start' => ['label' => 'Starting Number', 'type' => 'number', 'min' => 1, 'max' => 999999999],
                    'invoice_width' => ['label' => 'Width of Numeric Part', 'type' => 'number', 'min' => 1, 'max' => 12],
                    'invoice_zero' => ['label' => 'Prefill With Zero', 'type' => 'boolean'],
                    'invoice_from' => ['label' => 'Applicable From', 'type' => 'date'],
                    'invoice_restart' => ['label' => 'Restart Number Every', 'type' => 'select', 'options' => ['year' => 'Year', 'month' => 'Month']],
                    'invoice_prefix' => ['label' => 'Prefix', 'type' => 'text'],
                    'invoice_suffix' => ['label' => 'Suffix', 'type' => 'text'],
                ],
                'Receipt Settings' => [
                    'receipt_type' => ['label' => 'Receipt Type', 'type' => 'select', 'options' => ['automatic' => 'Automatic', 'manual' => 'Manual']],
                    'receipt_start' => ['label' => 'Starting Number', 'type' => 'number', 'min' => 1, 'max' => 999999999],
                    'receipt_width' => ['label' => 'Width of Numeric Part', 'type' => 'number', 'min' => 1, 'max' => 12],
                    'receipt_zero' => ['label' => 'Prefill With Zero', 'type' => 'boolean'],
                    'receipt_from' => ['label' => 'Applicable From', 'type' => 'date'],
                    'receipt_restart' => ['label' => 'Restart Number Every', 'type' => 'select', 'options' => ['year' => 'Year', 'month' => 'Month']],
                    'receipt_prefix' => ['label' => 'Prefix', 'type' => 'text'],
                    'receipt_suffix' => ['label' => 'Suffix', 'type' => 'text'],
                ],
            ],
        ],
        'biometric-manager' => [
            'title' => 'Fitness Center Biometric Manager',
            'groups' => [
                'Biometric Settings' => [
                    'has_biometric' => ['label' => 'Has ESSL Biometric Device', 'type' => 'boolean'],
                    'device_server' => ['label' => 'Biometric Device Server', 'type' => 'select', 'options' => ['epush' => 'ESSL EPUSH', 'etime' => 'ESSL E-Time']],
                    'serial_number' => ['label' => 'Biometric Serial Number', 'type' => 'text'],
                    'serial_number_two' => ['label' => 'Second Biometric Serial Number', 'type' => 'text'],
                    'block_expired' => ['label' => 'Deactivate Member On Expiry', 'type' => 'boolean'],
                    'block_balance' => ['label' => 'Deactivate Member On Balance Due', 'type' => 'boolean'],
                    'block_pt_expired' => ['label' => 'Block Expired PT Memberships', 'type' => 'boolean'],
                    'email_alerts' => ['label' => 'Biometric Operations Email Alert', 'type' => 'boolean'],
                    'alert_email' => ['label' => 'Alert Email Address', 'type' => 'email'],
                ],
                'Vital Device Settings' => [
                    'has_vital' => ['label' => 'Has Vital Door Open System', 'type' => 'boolean'],
                    'vital_device_id' => ['label' => 'Vital Device ID', 'type' => 'text'],
                    'vital_mqtt_id' => ['label' => 'Vital MQTT Client ID', 'type' => 'text'],
                    'vital_message' => ['label' => 'Vital Display Message', 'type' => 'text'],
                    'vital_ou_id' => ['label' => 'Vital OU ID', 'type' => 'text'],
                    'vital_device_id_two' => ['label' => 'Second Vital Device ID', 'type' => 'text'],
                    'vital_mqtt_id_two' => ['label' => 'Second Vital MQTT Client ID', 'type' => 'text'],
                    'vital_message_two' => ['label' => 'Second Vital Display Message', 'type' => 'text'],
                    'vital_ou_id_two' => ['label' => 'Second Vital OU ID', 'type' => 'text'],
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
                    'checkout_minutes' => ['label' => 'Default Checkout Time (Minutes)', 'type' => 'number', 'min' => 1, 'max' => 1440],
                    'alert_email' => ['label' => 'Device Operations Email Alert', 'type' => 'email'],
                ],
            ],
        ],
        'dlt-otp-manager' => [
            'title' => 'Fitness Center DLT OTP Manager',
            'groups' => [
                'DLT & Vendor' => [
                    'operator' => ['label' => 'DLT Operator', 'type' => 'select', 'options' => ['vodafone' => 'Vodafone Idea', 'airtel' => 'Airtel', 'bsnl' => 'BSNL', 'mtnl' => 'MTNL', 'jio' => 'Jio', 'tata' => 'Tata', 'videocon' => 'Videocon']],
                    'principal_entity_id' => ['label' => 'DLT Principal Entity ID', 'type' => 'text'],
                    'sms_header_id' => ['label' => 'DLT SMS Header ID', 'type' => 'text'],
                    'sms_template_id' => ['label' => 'DLT SMS Template ID', 'type' => 'text'],
                    'vendor_template_id' => ['label' => 'Vendor OTP Template ID', 'type' => 'text'],
                    'vendor_auth_api_key' => ['label' => 'Vendor Auth API Key', 'type' => 'password'],
                    'sender_id' => ['label' => 'DLT Sender ID', 'type' => 'text'],
                ],
                'Apps & OTP' => [
                    'customer_app_name' => ['label' => 'Customer App Name', 'type' => 'text'],
                    'customer_app_hash' => ['label' => 'Customer App 11 Character Hash', 'type' => 'text'],
                    'trainer_app_name' => ['label' => 'Trainer App Name', 'type' => 'text'],
                    'trainer_app_hash' => ['label' => 'Trainer App 11 Character Hash', 'type' => 'text'],
                    'otp_length' => ['label' => 'OTP Length', 'type' => 'number', 'min' => 4, 'max' => 8],
                    'otp_expiry_minutes' => ['label' => 'OTP Expiry Time (Minutes)', 'type' => 'number', 'min' => 1, 'max' => 30],
                    'otp_message' => ['label' => 'DLT OTP Message', 'type' => 'textarea'],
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
                    'hostname' => ['label' => 'SMTP Hostname', 'type' => 'text'],
                    'port' => ['label' => 'Port', 'type' => 'number', 'min' => 1, 'max' => 65535],
                    'security' => ['label' => 'Email Security', 'type' => 'select', 'options' => ['tls' => 'TLS (587)', 'ssl' => 'SSL (465)']],
                    'username' => ['label' => 'Sender Email', 'type' => 'email'],
                    'smtp_password' => ['label' => 'Sender Password', 'type' => 'password'],
                    'sender_name' => ['label' => 'Sender Name', 'type' => 'text'],
                ],
            ],
        ],
        'currency' => [
            'title' => 'Currency Setting',
            'groups' => [
                'Currency & Tax' => [
                    'currency' => ['label' => 'Currency', 'type' => 'select', 'options' => ['INR' => 'INR', 'USD' => 'USD', 'CHF' => 'CHF', 'EUR' => 'EUR', 'AED' => 'AED', 'SCR' => 'SCR', 'KWD' => 'KWD', 'MAD' => 'MAD', 'OMR' => 'OMR', 'QAR' => 'QAR', 'PKR' => 'PKR', 'LBP' => 'LBP', 'SGD' => 'SGD', 'SAR' => 'SAR', 'THB' => 'THB', 'BHD' => 'BHD', 'MYR' => 'MYR', 'GBP' => 'GBP', 'NPR' => 'NPR', 'PHP' => 'PHP', 'CDF' => 'CDF', 'DZD' => 'DZD', 'MZN' => 'MZN', 'KES' => 'KES', 'BDT' => 'BDT', 'MUR' => 'MUR']],
                    'tax_name' => ['label' => 'Tax Name', 'type' => 'text'],
                ],
            ],
        ],
    ];

    public const array ANNOUNCEMENTS = ['holidays' => 'Fitness Center Holiday', 'notices' => 'Notices', 'rules' => 'Rules'];

    /** @return array<string, array{label: string, type: string, options?: array<string, string>, min?: int, max?: int}> */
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
                'select' => array_key_first($field['options']),
                'number' => $field['min'],
                default => null,
            };
        }

        return array_replace($defaults, match ($page) {
            'currency' => ['currency' => 'INR', 'tax_name' => 'GST'],
            'email-manager' => ['port' => 587],
            'dlt-otp-manager' => ['otp_length' => 6, 'otp_expiry_minutes' => 10],
            'invoice-settings' => ['invoice_width' => 5, 'receipt_width' => 5],
            'extended-biometric-manager' => ['checkout_minutes' => 120],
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
