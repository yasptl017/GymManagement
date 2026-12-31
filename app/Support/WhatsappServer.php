<?php

namespace App\Support;

use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * How the gyms' own linked phones send free WhatsApp, as the super admin chose: from this web hosting (a Node.js
 * worker run by cron, see WhatsappHostingWorker, phones linked by pairing code) or through the platform's own
 * WhatsApp gateway server (wuzapi on a VPS, phones linked by QR code). An instance talks to that server; the
 * super admin saves its address and admin token, and each linked phone is a gateway user with its own token.
 *
 * @see https://github.com/asternic/wuzapi
 */
class WhatsappServer
{
    public const string PROVIDER = 'whatsapp-server';

    /** Phones are linked by pairing code and messages go out from the cron worker on this hosting. */
    public const string MODE_HOSTING = 'hosting';

    /** Phones are linked by QR code to a wuzapi server on a VPS. */
    public const string MODE_SERVER = 'server';

    public function __construct(private MessagingAccount $server) {}

    /**
     * The sending mode the super admin chose, or null while free WhatsApp is not set up.
     */
    public static function mode(): ?string
    {
        $settings = MessagingAccount::for(null, self::PROVIDER);
        if (! $settings->exists) {
            return null;
        }

        return $settings->setting('mode') ?? (filled($settings->setting('base_url')) ? self::MODE_SERVER : null);
    }

    /**
     * Whether gyms can link their own phones to send free WhatsApp.
     */
    public static function available(): bool
    {
        return self::mode() === self::MODE_HOSTING || self::configured() !== null;
    }

    /**
     * The saved gateway server, or null while the super admin has not set one up (or sends from this hosting).
     */
    public static function configured(): ?self
    {
        $server = MessagingAccount::for(null, self::PROVIDER);
        if (self::mode() !== self::MODE_SERVER) {
            return null;
        }

        return filled($server->setting('base_url')) && $server->credential('admin_token') !== null ? new self($server) : null;
    }

    /**
     * The gateway users, which proves the address and admin token are right.
     */
    public function users(): Response
    {
        return $this->admin()->get('admin/users');
    }

    /**
     * Create the gateway user a new phone links to.
     */
    public function createUser(string $name, string $token): Response
    {
        return $this->admin()->post('admin/users', ['name' => $name, 'token' => $token, 'webhook' => '', 'events' => 'Message']);
    }

    public function deleteUser(string $id): Response
    {
        return $this->admin()->delete('admin/users/'.rawurlencode($id));
    }

    /**
     * Open the phone's session on the server, which a QR code and sending both need.
     */
    public function connect(WhatsappDevice $device): Response
    {
        return $this->device($device)->post('session/connect', ['Subscribe' => ['Message'], 'Immediate' => true]);
    }

    /**
     * Whether the phone is linked, e.g. {"data": {"Connected": true, "LoggedIn": true}}.
     */
    public function status(WhatsappDevice $device): Response
    {
        return $this->device($device)->get('session/status');
    }

    /**
     * The QR code to scan, as {"data": {"QRCode": "data:image/png;base64,..."}}.
     */
    public function qr(WhatsappDevice $device): Response
    {
        return $this->device($device)->get('session/qr');
    }

    public function logout(WhatsappDevice $device): Response
    {
        return $this->device($device)->post('session/logout');
    }

    public function sendText(WhatsappDevice $device, string $to, string $body): Response
    {
        return $this->device($device)->post('chat/send/text', ['Phone' => WhatsappCloudApi::normalizePhone($to), 'Body' => $body]);
    }

    /**
     * Send a file, such as a receipt PDF, with the message as its caption.
     */
    public function sendDocument(WhatsappDevice $device, string $to, string $filename, string $contents, string $caption): Response
    {
        return $this->device($device)->post('chat/send/document', [
            'Phone' => WhatsappCloudApi::normalizePhone($to), 'FileName' => $filename, 'Caption' => $caption,
            'Document' => 'data:application/octet-stream;base64,'.base64_encode($contents),
        ]);
    }

    /**
     * Whether the server accepted the request: it answers {"code": 200, "success": true, "data": ...}.
     */
    public static function ok(Response $response): bool
    {
        return $response->successful() && $response->json('success') !== false;
    }

    /**
     * Whether the phone is linked and logged in.
     */
    public static function loggedIn(Response $status): bool
    {
        return self::ok($status) && (bool) ($status->json('data.LoggedIn') ?? $status->json('data.loggedIn') ?? false);
    }

    /**
     * The linked phone's number from the status, e.g. "917048268687:12@s.whatsapp.net" gives 917048268687.
     */
    public static function linkedPhone(Response $status): ?string
    {
        $jid = (string) ($status->json('data.Jid') ?? $status->json('data.jid') ?? '');
        $phone = preg_replace('/\D+/', '', (string) strtok($jid, ':@'));

        return $phone !== '' && strlen($phone) <= 20 ? $phone : null;
    }

    /**
     * The PNG bytes of the QR code, or null when there is none (e.g. the phone is already linked).
     */
    public static function qrPng(Response $response): ?string
    {
        $code = (string) $response->json('data.QRCode');
        if (! self::ok($response) || ! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $code, $match)) {
            return null;
        }
        $png = base64_decode($match[1], true);

        return $png !== false && str_starts_with($png, "\x89PNG") ? $png : null;
    }

    /**
     * Whether a failed send means the phone itself is not linked any more, so the next phone should be tried.
     */
    public static function phoneOffline(Response $response): bool
    {
        return $response->status() === 401 || (bool) preg_match('/no session|not connected|not logged|logged out|disconnected/i', self::errorMessage($response));
    }

    public static function errorMessage(Response $response): string
    {
        $error = $response->json('error') ?? $response->json('message');

        return is_string($error) && $error !== '' ? mb_substr($error, 0, 300) : "The WhatsApp server returned an error (HTTP {$response->status()}).";
    }

    private function admin(): PendingRequest
    {
        return $this->request()->withHeaders(['Authorization' => (string) $this->server->credential('admin_token')]);
    }

    private function device(WhatsappDevice $device): PendingRequest
    {
        return $this->request()->withHeaders(['token' => $device->token]);
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) $this->server->setting('base_url'), '/').'/')->acceptJson()->asJson()->timeout(20);
    }
}
