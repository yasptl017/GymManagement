<?php

namespace App\Support;

/**
 * What the WhatsApp settings page offers: automatic messages, salutations and message templates.
 */
class WhatsappOptions
{
    /**
     * Messages sent by the daily schedule, with the time they go out.
     *
     * @var array<string, array{label: string, time: string}>
     */
    public const array SCHEDULED = [
        'birthday' => ['label' => 'Birthday', 'time' => '04:00 AM'],
        'balance_due' => ['label' => 'Balance Due', 'time' => '05:00 AM'],
        'on_expiry' => ['label' => 'On Expiry', 'time' => '08:00 AM'],
        'before_expiry' => ['label' => 'Before Expiry', 'time' => '06:00 AM'],
        'after_expiry' => ['label' => 'After Expiry', 'time' => '07:00 AM'],
        'irregular_members' => ['label' => 'Irregular Members', 'time' => '08:00 AM'],
    ];

    /**
     * Messages sent when something happens.
     *
     * @var array<string, string>
     */
    public const array EVENTS = [
        'enquiry' => 'Enquiry',
        'bill_creation' => 'Subscription Bill',
        'paid_balance' => 'Paid Balance',
    ];

    /**
     * General switches for how messages are sent.
     *
     * @var array<string, string>
     */
    public const array PREFERENCES = [
        'auto_resend' => 'Auto Resend',
        'internationalization' => 'Internationalization',
        'customized_bill_creation' => 'Customized Bill Message',
    ];

    /**
     * Switched on for a gym that has not saved its settings yet.
     *
     * @var list<string>
     */
    public const array DEFAULT_ENABLED = [
        'birthday', 'balance_due', 'on_expiry', 'before_expiry', 'after_expiry',
        'enquiry', 'bill_creation', 'auto_resend', 'internationalization', 'customized_bill_creation',
    ];

    /**
     * How every message greets the customer.
     *
     * @var list<string>
     */
    public const array SALUTATIONS = ['Dear', 'Hello', 'Respected', 'Hi', 'Hey', 'Greetings'];

    /**
     * WhatsApp's limit on the length of a text message.
     */
    public const int MAX_MESSAGE_LENGTH = 4096;

    private const array CUSTOMER_VARIABLES = [
        'cust_first_name' => 'Customer First Name',
        'cust_last_name' => 'Customer Last Name',
        'fitness_center_name' => 'Fitness Center Name',
    ];

    /**
     * Templates the gym writes in full, with the variables each one understands.
     *
     * @return array<string, array{title: string, icon: string, variables: array<string, string>, placeholder: string, rows: int}>
     */
    public static function templates(): array
    {
        return [
            'birthday_template' => [
                'title' => 'Birthday Template',
                'icon' => 'heart',
                'variables' => self::CUSTOMER_VARIABLES,
                'placeholder' => 'Happy Birthday {cust_first_name} {cust_last_name} from {fitness_center_name} Family.',
                'rows' => 3,
            ],
            'irregular_member_template' => [
                'title' => 'Irregular Members Template',
                'icon' => 'users',
                'variables' => self::CUSTOMER_VARIABLES,
                'placeholder' => "Hi {cust_first_name} {cust_last_name},\n\nIt has been long time you have visited our center.\n\nPlease visit us and let us restart this wonderful journey together - {fitness_center_name}",
                'rows' => 4,
            ],
            'enquiry_template' => [
                'title' => 'New Enquiry Welcome Message Template',
                'icon' => 'chat',
                'variables' => [
                    ...self::CUSTOMER_VARIABLES,
                    'fitness_center_phone' => 'Fitness Center Phone Number',
                    'android_url' => 'Android URL',
                    'website_url' => 'Website URL',
                    'ios_url' => 'iOS URL',
                ],
                'placeholder' => "Hi {cust_first_name} {cust_last_name},\n\nWelcome to {fitness_center_name}!\n\nCall: {fitness_center_phone}\nWeb: {website_url}",
                'rows' => 6,
            ],
            'customized_bill_template' => [
                'title' => 'Fully Customized Bill Creation Template',
                'icon' => 'document',
                'variables' => [
                    'cust_first_name' => 'Customer First Name',
                    'cust_last_name' => 'Customer Last Name',
                    'membership' => 'Membership Plan Name',
                    'total_amount' => 'Total Amount By Customer',
                    'paid_amount' => 'Total Amount Paid By Customer',
                    'balance_amount' => 'Pending Amount By Customer',
                    'receipt_link' => 'Receipt Link',
                    'start_date' => 'Subscription Start Date',
                    'end_date' => 'Subscription End Date',
                ],
                'placeholder' => "Dear {cust_first_name} {cust_last_name}, Thanking you for subscribing {membership} for Rs. {total_amount}. Your subscription duration is between {start_date} - {end_date}.\n\nYou can find your receipt by clicking on the link below\n{receipt_link}",
                'rows' => 6,
            ],
        ];
    }

    /**
     * Messages with a fixed system prefix; the gym only writes what follows it.
     * In the prefix examples, ":salutation" is replaced by the gym's salutation.
     *
     * @return array<string, array{title: string, icon: string, prefix: string, placeholder: string, default: string|null}>
     */
    public static function suffixMessages(): array
    {
        $renew = 'Renew Immediately to continue using the services.';

        return [
            'suffix_bill_creation' => [
                'title' => 'Subscription Bill Creation Message',
                'icon' => 'document',
                'prefix' => ":salutation John Doe,\n\nThanks for subscribing (Golden Membership), Your Total Amount Paid is Rs. 11000.\n\nYou can find your receipt by clicking on the link:\nhttps://example.com/receipts/946214",
                'placeholder' => 'Feel free to contact us in case of any queries.',
                'default' => 'Feel free to contact us in case of any queries.',
            ],
            'suffix_before_expiry' => [
                'title' => 'Before Expiry Message',
                'icon' => 'clock',
                'prefix' => ':salutation John Doe, Your Membership Plan (Golden Membership) Will Expire in 3 Days.',
                'placeholder' => $renew,
                'default' => $renew,
            ],
            'suffix_after_expiry' => [
                'title' => 'After Expiry Message',
                'icon' => 'clock',
                'prefix' => ':salutation John Doe, Your Membership Plan (Golden Membership) Has Expired 3 Days Ago.',
                'placeholder' => $renew,
                'default' => $renew,
            ],
            'suffix_on_expiry' => [
                'title' => 'On Day Of Expiry Message',
                'icon' => 'bell',
                'prefix' => ':salutation John Doe, Your Membership Plan (Golden Membership) Is Expiring Today.',
                'placeholder' => $renew,
                'default' => $renew,
            ],
            'suffix_balance_due' => [
                'title' => 'Renewal Balance Due Message',
                'icon' => 'credit-card',
                'prefix' => ':salutation John Doe, Your Balance Payment Of Rs. 5000/- is due on 10-11-2026.',
                'placeholder' => $renew,
                'default' => $renew,
            ],
            'suffix_paid_balance' => [
                'title' => 'Balance Paid Message',
                'icon' => 'credit-card',
                'prefix' => ":salutation John Doe,\n\nThanking you for paying your balance due amount of Rs 800.\nYour subscription duration is between 10 July, 2026 - 23 July, 2026.\n\nYou can find your receipt by clicking on the link below:\nhttps://example.com/receipts/946214",
                'placeholder' => 'Thank you for your payment.',
                'default' => null,
            ],
        ];
    }

    /**
     * Every switch on the settings page.
     *
     * @return list<string>
     */
    public static function automationKeys(): array
    {
        return [...array_keys(self::SCHEDULED), ...array_keys(self::EVENTS), ...array_keys(self::PREFERENCES)];
    }

    /**
     * Settings for a gym that has not saved any yet.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'enabled_automations' => self::DEFAULT_ENABLED,
            'salutation' => self::SALUTATIONS[0],
            ...array_map(fn (array $message): ?string => $message['default'], self::suffixMessages()),
        ];
    }

    /**
     * Fill a template's {variables}; unknown variables are left as they are.
     *
     * @param  array<string, string|int|float|null>  $values
     */
    public static function fill(string $template, array $values): string
    {
        return strtr($template, collect($values)->mapWithKeys(fn ($value, string $key): array => ['{'.$key.'}' => (string) $value])->all());
    }
}
