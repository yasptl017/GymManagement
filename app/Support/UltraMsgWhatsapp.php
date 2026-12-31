<?php

namespace App\Support;

use App\Models\MessagingAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The third-party (QR linked) WhatsApp gateway, UltraMsg, with a gym's own instance and token.
 *
 * @see https://docs.ultramsg.com
 */
class UltraMsgWhatsapp
{
    public function __construct(private MessagingAccount $account) {}

    /**
     * Whether the linked phone is authenticated, e.g. {"status": {"accountStatus": {"status": "authenticated"}}}.
     */
    public function status(): Response
    {
        return $this->request()->get('instance/status', ['token' => $this->account->credential('token')]);
    }

    /**
     * The phone number and name linked to the instance.
     */
    public function me(): Response
    {
        return $this->request()->get('instance/me', ['token' => $this->account->credential('token')]);
    }

    /**
     * The QR code image to scan from WhatsApp › Linked Devices.
     */
    public function qrImage(): Response
    {
        return $this->request()->accept('image/png')->get('instance/qr', ['token' => $this->account->credential('token')]);
    }

    public function logout(): Response
    {
        return $this->request()->asForm()->post('instance/logout', ['token' => $this->account->credential('token')]);
    }

    public function sendText(string $to, string $body): Response
    {
        return $this->request()->asForm()->post('messages/chat', ['token' => $this->account->credential('token'), 'to' => WhatsappCloudApi::normalizePhone($to), 'body' => $body]);
    }

    /**
     * Send a file, such as a receipt PDF, with the message as its caption.
     */
    public function sendDocument(string $to, string $filename, string $contents, string $caption): Response
    {
        return $this->request()->asForm()->post('messages/document', [
            'token' => $this->account->credential('token'), 'to' => WhatsappCloudApi::normalizePhone($to),
            'filename' => $filename, 'document' => base64_encode($contents), 'caption' => $caption,
        ]);
    }

    /**
     * Whether a send was accepted: UltraMsg answers {"sent": "true", "id": ...}.
     */
    public static function sent(Response $response): bool
    {
        return $response->successful() && in_array($response->json('sent'), ['true', true], true);
    }

    public static function errorMessage(Response $response): string
    {
        $error = $response->json('error');
        if (is_array($error)) {
            $error = collect($error)->flatten()->filter(fn (mixed $value): bool => is_string($value))->implode(' ');
        }

        return is_string($error) && $error !== '' ? $error : "The WhatsApp gateway returned an error (HTTP {$response->status()}).";
    }

    /**
     * Whether the linked phone is connected and can send.
     */
    public static function connected(Response $status): bool
    {
        return $status->successful() && $status->json('status.accountStatus.status') === 'authenticated';
    }

    private function request(): PendingRequest
    {
        $instance = preg_replace('/[^A-Za-z0-9]/', '', (string) $this->account->setting('instance_id'));

        return Http::baseUrl(rtrim(config('services.ultramsg.base_url'), '/').'/'.$instance.'/')->acceptJson()->timeout(20);
    }
}
