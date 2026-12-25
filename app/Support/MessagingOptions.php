<?php

namespace App\Support;

/**
 * The automatic messages of the SMS and third-party WhatsApp settings pages, as the reference panel lists them.
 */
class MessagingOptions
{
    /**
     * Scheduled messages with the time they go out, then the ones events trigger.
     *
     * @var array<string, array{label: string, time: ?string}>
     */
    public const array AUTOMATIONS = [
        'birthday' => ['label' => 'Birthday', 'time' => '11:00 AM'],
        'balance_due' => ['label' => 'Balance Due', 'time' => '07:30 AM'],
        'on_expiry' => ['label' => 'On Expiry', 'time' => '07:30 AM'],
        'before_expiry' => ['label' => 'Before Expiry', 'time' => '07:30 AM'],
        'after_expiry' => ['label' => 'After Expiry', 'time' => '07:30 AM'],
        'irregular_member' => ['label' => 'Irregular Members', 'time' => '11:00 AM'],
        'class_reminder' => ['label' => 'Class Reminder', 'time' => '07:30 PM'],
        'enquiry' => ['label' => 'Enquiry', 'time' => null],
        'subscription' => ['label' => 'Subscription Bill', 'time' => null],
    ];

    /**
     * Default third-party WhatsApp texts; {name}, {plan}, {end_date}, {balance} and {gym} are filled in per client.
     *
     * @var array<string, string>
     */
    public const array WHATSAPP_TEXTS = [
        'birthday' => 'Happy Birthday {name}! Wishing you a healthy and fit year ahead. – {gym}',
        'balance_due' => 'Hi {name}, a balance of {balance} is due on your {plan} membership. – {gym}',
        'on_expiry' => 'Hi {name}, your {plan} membership expires on {end_date}. Renew to keep training! – {gym}',
        'before_expiry' => 'Hi {name}, your {plan} membership expires on {end_date}. Renew early to avoid a break. – {gym}',
        'after_expiry' => 'Hi {name}, your {plan} membership expired on {end_date}. We miss you – renew today! – {gym}',
        'irregular_member' => 'Hi {name}, we have not seen you at {gym} for a while. Your goals are waiting!',
        'class_reminder' => 'Hi {name}, a reminder of your class tomorrow at {gym}.',
        'enquiry' => 'Hi {name}, thank you for visiting {gym}. We look forward to seeing you again!',
        'subscription' => 'Hi {name}, thank you for joining {plan} at {gym}. Your membership runs until {end_date}.',
    ];

    /**
     * The settings of a messaging account with its switches and templates filled in.
     *
     * @param  array<string, mixed>  $settings
     * @return array{automations: list<string>, templates: array<string, string>}
     */
    public static function withDefaults(array $settings, bool $whatsapp): array
    {
        $templates = array_map(fn (mixed $value): string => (string) $value, (array) ($settings['templates'] ?? []));

        return [
            'automations' => array_values(array_intersect((array) ($settings['automations'] ?? []), array_keys(self::AUTOMATIONS))),
            'templates' => $whatsapp ? [...self::WHATSAPP_TEXTS, ...array_filter($templates)] : $templates,
        ];
    }
}
