<?php

namespace App\Support;

use App\Models\Branch;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * The QR Codes & Links page: every public link of a branch, ready to copy or print as a QR code.
 */
class PublicLinks
{
    /**
     * Rows of the page, in the old site's order.
     *
     * @return array<string, array{name: string, url: ?string, qr: bool, missing?: string, settings?: string}>
     */
    public static function for(Branch $branch): array
    {
        $site = new PublicSite($branch);
        $code = $branch->publicCode();

        return [
            'enroll' => ['name' => 'Enroll Now', 'url' => route('site.enquiry.create', $code), 'qr' => true],
            'enroll-client-rep' => ['name' => 'Add Enquiry (Client Rep)', 'url' => route('site.enquiry.create', [$code, 'client-rep']), 'qr' => true],
            'android' => ['name' => 'Android App Link', 'url' => self::appUrl($site->setting('android_app_url')), 'qr' => true, 'missing' => 'Please insert a link if avaliable.'],
            'ios' => ['name' => 'iOS App Link', 'url' => self::appUrl($site->setting('ios_app_url')), 'qr' => true, 'missing' => 'Please insert a link if avaliable.'],
            'enroll-client-rep-optional' => ['name' => 'Enroll Now Form (Client Rep Optional)', 'url' => route('site.enquiry.create', [$code, 'client-rep-optional']), 'qr' => true],
            'enrollment' => ['name' => 'Enrollment (enquiry) form with signature', 'url' => route('site.enrollment.create', $code), 'qr' => true],
            'landing-light' => ['name' => 'Landing page Light Mode', 'url' => route('site.home', $code), 'qr' => true],
            'landing-dark' => ['name' => 'Landing page Dark Mode', 'url' => route('site.home', [$code, 'mode' => 'dark']), 'qr' => true],
            'self-service' => ['name' => 'Self Service QR', 'url' => route('site.self-service', $code), 'qr' => true, 'settings' => route('gym.qr-codes.page-settings.edit', ['branch_id' => $branch->id])],
            'app' => ['name' => 'App Download Page', 'url' => route('site.app', $code), 'qr' => true],
            'check-in-desk' => ['name' => 'Check(In/Out)', 'url' => route('gym.check-ins.index'), 'qr' => false],
            'check-in' => ['name' => 'Check In Attendance QR Code', 'url' => route('site.check-in.show', $code), 'qr' => true],
        ];
    }

    /**
     * The QR code of a link as an SVG document.
     */
    public static function svg(string $url, int $size = 300): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd));

        return $writer->writeString($url);
    }

    /**
     * The QR code of a link as SVG markup to place in a page.
     */
    public static function inlineSvg(string $url, int $size = 120): string
    {
        return (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', self::svg($url, $size));
    }

    private static function appUrl(mixed $url): ?string
    {
        return is_string($url) && preg_match('#^https?://#i', $url) ? $url : null;
    }
}
