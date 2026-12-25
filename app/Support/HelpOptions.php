<?php

namespace App\Support;

/**
 * Products, modules and video links of the Tutorial & Help Videos pages.
 */
class HelpOptions
{
    /**
     * FAQ product (route value) => its page title.
     *
     * @var array<string, string>
     */
    public const array PRODUCTS = [
        'admin-dashboard' => 'Admin Dashboard',
        'trainer-dashboard' => 'Trainer Dashboard',
        'trainer-app' => 'Trainer Application',
        'customer-dashboard' => 'Customer Dashboard',
        'customer-app' => 'Customer Application',
    ];

    /**
     * Each product's modules, in the order their cards are shown.
     *
     * @var array<string, list<string>>
     */
    public const array MODULES = [
        'admin-dashboard' => ['Enquiry', 'Trainer', 'Reports', 'Batches', 'Memberships', 'App Setting', 'Transformation', 'Members', 'Accounts', 'Campaign', 'Challenge', 'Follow Ups', 'Staff', 'E-Commerce', 'Workout And Diet Plan', 'Fitness Center', 'Feedback'],
        'trainer-dashboard' => ['Workout Plan', 'Diet Plan', 'Custom Exercise', 'Recipe', 'App Link', 'Appointment', 'Batches', 'Profile', 'Courses'],
        'trainer-app' => ['Workout Plan', 'Diet Plan', 'Custom Exercise', 'Recipe', 'App Link', 'Appointment', 'Live sessions & Batches', 'Community', 'Transformation', 'Profile'],
        'customer-dashboard' => ['General', 'My Account', 'Memberships', 'Workout Plan', 'Diet Plan', 'Appointment'],
        'customer-app' => ['App Setting', 'Playstore Issue', 'Workout Plan', 'My Account', 'OTP Issue', 'Quick Action', 'Scan QR', 'Track Activity'],
    ];

    /**
     * Tutorial video categories.
     *
     * @var array<string, string>
     */
    public const array CATEGORIES = ['software' => 'Software', 'app' => 'App'];

    /**
     * Sites whose videos can be shown in a player on the help pages.
     *
     * @var list<string>
     */
    public const array VIDEO_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'drive.google.com', 'vimeo.com', 'player.vimeo.com'];

    /**
     * Every module of every product, for validation.
     *
     * @return list<string>
     */
    public static function allModules(): array
    {
        return array_values(array_unique(array_merge(...array_values(self::MODULES))));
    }

    /**
     * Whether a link points at a site whose videos the help pages can play.
     */
    public static function isVideoLink(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return parse_url($url, PHP_URL_SCHEME) === 'https' && in_array($host, self::VIDEO_HOSTS, true);
    }

    /**
     * The player address of a YouTube, Google Drive or Vimeo link, or null for any other link.
     */
    public static function embedUrl(string $url): ?string
    {
        if (! self::isVideoLink($url)) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $youtube = match (true) {
            $host === 'youtu.be' => trim($path, '/'),
            str_starts_with($path, '/embed/'), str_starts_with($path, '/shorts/'), str_starts_with($path, '/live/') => explode('/', $path)[2] ?? '',
            str_ends_with($host, 'youtube.com') => (string) ($query['v'] ?? ''),
            default => null,
        };

        if ($youtube !== null) {
            return preg_match('/^[\w-]{6,20}$/', $youtube) === 1 ? 'https://www.youtube.com/embed/'.$youtube : null;
        }

        if ($host === 'drive.google.com') {
            return preg_match('#/file/d/([\w-]+)#', $path, $matches) === 1 ? 'https://drive.google.com/file/d/'.$matches[1].'/preview' : null;
        }

        $vimeo = preg_match('#/(?:video/)?(\d+)#', $path, $matches) === 1 ? $matches[1] : null;

        return $vimeo ? 'https://player.vimeo.com/video/'.$vimeo : null;
    }
}
