<?php

namespace App\Jobs;

use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Support\Msg91Sms;
use App\Support\UltraMsgWhatsapp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;

/**
 * Sends one logged SMS (MSG91) or third-party WhatsApp (UltraMsg) message and records the outcome on the log.
 */
class SendLoggedMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public MessageLog $log) {}

    public function handle(): void
    {
        $log = $this->log;
        if ($log->status !== 'QUEUED') {
            return;
        }
        $account = MessagingAccount::query()->where('gym_id', $log->gym_id)->where('provider', $log->provider)->first();
        if (! $account || ! $account->credentials) {
            $log->update(['status' => 'FAILED', 'error' => 'The '.($log->channel === 'sms' ? 'SMS' : 'WhatsApp').' account is not set up.']);

            return;
        }
        try {
            if ($log->channel === 'sms') {
                $templateId = (string) ($log->payload['template_id'] ?? '');
                $response = (new Msg91Sms($account))->sendTemplate($templateId, [['mobiles' => $log->recipient, ...($log->payload['variables'] ?? [])]]);
                $sent = Msg91Sms::accepted($response);
                $log->update($sent ? ['status' => 'SENT', 'provider_message_id' => (string) $response->json('message'), 'error' => null] : ['status' => 'FAILED', 'error' => mb_substr(Msg91Sms::errorMessage($response), 0, 500)]);

                return;
            }
            $response = (new UltraMsgWhatsapp($account))->sendText($log->recipient, (string) $log->body);
            $sent = UltraMsgWhatsapp::sent($response);
            $log->update($sent ? ['status' => 'SENT', 'provider_message_id' => (string) $response->json('id'), 'error' => null] : ['status' => 'FAILED', 'error' => mb_substr(UltraMsgWhatsapp::errorMessage($response), 0, 500)]);
        } catch (ConnectionException) {
            $log->update(['status' => 'FAILED', 'error' => 'The provider could not be reached.']);
        }
    }
}
