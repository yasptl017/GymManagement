<?php

namespace App\Support;

use App\Models\MessagingAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Sends DLT-approved SMS through MSG91 with a gym's own auth key.
 *
 * @see https://docs.msg91.com/sms
 */
class Msg91Sms
{
    public function __construct(private MessagingAccount $account) {}

    /**
     * The SMS credits left on the gym's MSG91 account for the transactional route.
     */
    public function balance(): Response
    {
        return $this->request()->get('api/balance.json', ['authkey' => $this->account->credential('auth_key'), 'type' => config('services.msg91.balance_route')]);
    }

    /**
     * Sends one DLT template to many numbers; each recipient carries its own template variables.
     *
     * @param  list<array<string, string>>  $recipients  each with "mobiles" and the template's variables
     */
    public function sendTemplate(string $templateId, array $recipients): Response
    {
        return $this->request()->post('api/v5/flow', [
            'template_id' => $templateId,
            'short_url' => '0',
            'recipients' => $recipients,
        ]);
    }

    /**
     * The error MSG91 returned, or a general one.
     */
    public static function errorMessage(Response $response): string
    {
        $message = $response->json('message');

        return is_string($message) && $response->json('type') === 'error' ? $message : "MSG91 returned an error (HTTP {$response->status()}).";
    }

    /**
     * Whether MSG91 accepted the request; it answers errors with HTTP 200 and type "error".
     */
    public static function accepted(Response $response): bool
    {
        return $response->successful() && $response->json('type') !== 'error';
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.msg91.base_url'), '/').'/')
            ->withHeaders(['authkey' => (string) $this->account->credential('auth_key')])
            ->acceptJson()
            ->timeout(20);
    }
}
