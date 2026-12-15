<?php

namespace App\Support;

use App\Models\WhatsappSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Sends messages through Meta's WhatsApp Cloud API with a gym's own credentials.
 *
 * @see https://developers.facebook.com/docs/whatsapp/cloud-api
 */
class WhatsappCloudApi
{
    public function __construct(private WhatsappSetting $settings) {}

    /**
     * Look up the business phone number, proving the phone number ID and token work together.
     */
    public function phoneNumber(): Response
    {
        return $this->request()->get($this->settings->phone_number_id, [
            'fields' => 'display_phone_number,verified_name,quality_rating',
        ]);
    }

    /**
     * Send an approved message template, the only kind WhatsApp delivers outside a 24-hour customer chat window.
     *
     * @param  list<string>  $bodyParameters
     */
    public function sendTemplate(string $to, string $template, string $language = 'en_US', array $bodyParameters = []): Response
    {
        $components = $bodyParameters === [] ? [] : [[
            'type' => 'body',
            'parameters' => array_map(fn (string $text): array => ['type' => 'text', 'text' => $text], $bodyParameters),
        ]];

        return $this->send($to, 'template', [
            'template' => array_filter([
                'name' => $template,
                'language' => ['code' => $language],
                'components' => $components,
            ]),
        ]);
    }

    /**
     * Send a plain text message, delivered only within 24 hours of the customer's last message.
     */
    public function sendText(string $to, string $body): Response
    {
        return $this->send($to, 'text', ['text' => ['preview_url' => true, 'body' => $body]]);
    }

    /**
     * A phone number in the digits-only international form WhatsApp expects; a 10-digit
     * number gets the default country code.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return strlen($digits) === 10 ? config('services.whatsapp.default_country_code').$digits : $digits;
    }

    /**
     * The error message Meta returned, or a general one.
     */
    public static function errorMessage(Response $response): string
    {
        return $response->json('error.error_user_msg')
            ?? $response->json('error.message')
            ?? "WhatsApp returned an error (HTTP {$response->status()}).";
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(string $to, string $type, array $payload): Response
    {
        return $this->request()->post("{$this->settings->phone_number_id}/messages", [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => self::normalizePhone($to),
            'type' => $type,
            ...$payload,
        ]);
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.whatsapp.graph_url'), '/').'/'.$this->settings->api_version.'/')
            ->withToken($this->settings->access_token)
            ->acceptJson()
            ->timeout(15);
    }
}
