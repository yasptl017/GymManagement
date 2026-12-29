<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

/**
 * The address links are built with: the live domain set in APP_URL, or, while APP_URL is still a local
 * address, the address the visitor actually used.
 */
class PublicUrl
{
    /**
     * Build every link from APP_URL when it names a real domain; otherwise leave links to the request.
     */
    public static function configure(): void
    {
        $appUrl = rtrim((string) config('app.url'), '/');

        if (! self::isLocal($appUrl)) {
            URL::forceRootUrl($appUrl);
            URL::forceScheme((string) parse_url($appUrl, PHP_URL_SCHEME));
        }
    }

    /**
     * Whether the address points at this computer (localhost, 127.x, ::1 or 0.0.0.0) rather than a domain.
     */
    public static function isLocal(?string $url): bool
    {
        $host = strtolower(trim((string) parse_url((string) $url, PHP_URL_HOST), '[]'));

        return $host === '' || $host === 'localhost' || $host === '::1' || $host === '0.0.0.0' || str_starts_with($host, '127.');
    }
}
