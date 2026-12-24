<?php

namespace App\Support;

use App\Models\AppSetting;
use App\Models\Branch;

/**
 * The Page Settings of the Self Service QR page: the buttons a visitor sees after scanning it.
 */
class WebLinks
{
    /**
     * What a button opens.
     *
     * @var array<string, string>
     */
    public const array TYPES = [
        'ABOUT_US' => 'About Us',
        'ENQUIRY_FORM' => 'Enquiry Form',
        'ENROLLMENT_FORM' => 'Enrollment Form',
        'WEB' => 'Web page',
        'EXTERNAL_WEB' => 'External Web link',
        'QR_SCANNER' => 'Check-In with QR Scanner',
        'MY_ACCOUNT_TAB' => 'My Account',
        'VIEW_PARQ_FORM' => 'Fitness Form',
        'SUBSCRIPTIONS' => 'Membership plans',
        'FEEDBACK' => 'Feedback',
        'TRAINERS_LIST' => 'Trainers List',
        'CONTACT' => 'Contact us',
        'FITNESS_RULES' => 'Rules',
        'FITNESS_NOTICES' => 'Notices',
        'WEB_WITH_DATA' => 'Web with data',
        'FREE_TRIAL' => 'Free Trial',
        'VIDEO' => 'Video Page',
        'OFFERS' => 'Offers',
        'CUSTOM_SCREEN' => 'Custom Screen',
        'CHECKIN_WITH_MOBILE' => 'Check-In with mobile number',
        'ADD_MEASUREMENT' => 'Add Measurement',
    ];

    /**
     * Who sees a button.
     *
     * @var array<string, string>
     */
    public const array VISIBILITY = ['PAID' => 'Paid Users', 'FREE' => 'Free Users', 'BOTH' => 'Both (Paid/Free)'];

    /**
     * Types that only open the web address entered for them.
     *
     * @var list<string>
     */
    public const array URL_TYPES = ['WEB', 'EXTERNAL_WEB', 'WEB_WITH_DATA', 'CUSTOM_SCREEN', 'VIEW_PARQ_FORM', 'MY_ACCOUNT_TAB', 'FEEDBACK', 'ADD_MEASUREMENT'];

    public const int MAX_LINKS = 50;

    /**
     * The buttons a new fitness center starts with.
     *
     * @var list<array{name: string, type: string, icon: string, url: ?string, visibility: string}>
     */
    public const array DEFAULTS = [
        ['name' => 'Submit on Enquiry', 'type' => 'ENQUIRY_FORM', 'icon' => 'contact.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Check In With Mobile number', 'type' => 'CHECKIN_WITH_MOBILE', 'icon' => 'myprofile.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Checkin with QR Scanner', 'type' => 'QR_SCANNER', 'icon' => 'Search.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Fill Enrolment Form', 'type' => 'ENROLLMENT_FORM', 'icon' => 'contact.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Fill Fitness Form', 'type' => 'VIEW_PARQ_FORM', 'icon' => 'measurement.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'My Account', 'type' => 'MY_ACCOUNT_TAB', 'icon' => 'refer_friend.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Our Packages', 'type' => 'SUBSCRIPTIONS', 'icon' => 'browse_plan.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Our Trainers', 'type' => 'TRAINERS_LIST', 'icon' => 'pt.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'About Us', 'type' => 'ABOUT_US', 'icon' => 'website.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'FC Gallery', 'type' => 'OFFERS', 'icon' => 'our_blogs.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Facility Tour Video', 'type' => 'VIDEO', 'icon' => 'our_blogs.png', 'url' => null, 'visibility' => 'BOTH'],
        ['name' => 'Feedback', 'type' => 'FEEDBACK', 'icon' => 'contact.png', 'url' => null, 'visibility' => 'BOTH'],
    ];

    /**
     * The branch's buttons in order: as saved, or the defaults.
     *
     * @return list<array{name: string, type: string, icon: string, url: ?string, visibility: string}>
     */
    public static function for(Branch $branch): array
    {
        $saved = AppSetting::query()->where('branch_id', $branch->id)->first()?->settings['web_links'] ?? null;

        return is_array($saved) ? array_values($saved) : self::DEFAULTS;
    }

    /**
     * Save the branch's buttons in the order given.
     *
     * @param  list<array{name: string, type: string, icon: string, url: ?string, visibility: string}>  $links
     */
    public static function save(Branch $branch, array $links): void
    {
        $record = AppSetting::query()->where('branch_id', $branch->id)->first() ?? new AppSetting;
        $record->branch_id = $branch->id;
        $record->settings = [...($record->settings ?? []), 'web_links' => array_values($links)];
        $record->save();
    }

    /**
     * Where a button opens for a visitor, or null when there is nothing to open on the web.
     *
     * @param  array{name: string, type: string, icon: string, url: ?string, visibility: string}  $link
     */
    public static function url(Branch $branch, array $link, PublicSite $site): ?string
    {
        if (! empty($link['url'])) {
            return $link['url'];
        }

        $code = $branch->publicCode();

        return match ($link['type']) {
            'ENQUIRY_FORM', 'FREE_TRIAL' => route('site.enquiry.create', [$code, 'client-rep-optional']),
            'ENROLLMENT_FORM' => route('site.enrollment.create', $code),
            'CHECKIN_WITH_MOBILE', 'QR_SCANNER' => route('site.check-in.show', $code),
            'SUBSCRIPTIONS' => route('site.packages', $code),
            'TRAINERS_LIST' => route('site.trainers', $code),
            'ABOUT_US' => route('site.about', $code),
            'CONTACT' => route('site.about', $code).'#contact',
            'OFFERS' => route('site.home', $code).'#gallery',
            'FITNESS_RULES' => route('site.announcements', [$code, 'rules']),
            'FITNESS_NOTICES' => route('site.announcements', [$code, 'notices']),
            'VIDEO' => $site->social()['video_link'] ?? $site->social()['youtube_link'] ?? null,
            default => null,
        };
    }
}
