<?php

namespace App\Jobs;

use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use App\Support\AutomaticMessages;
use App\Support\MessageCenter;
use App\Support\Msg91Sms;
use App\Support\SubscriptionReceipt;
use App\Support\UltraMsgWhatsapp;
use App\Support\WhatsappServer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;

/**
 * Sends one logged SMS (MSG91) or third-party WhatsApp message and records the outcome on the log. Third-party
 * WhatsApp goes out through the gym's own linked phones when it has any, otherwise through UltraMsg.
 */
class SendLoggedMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** The hour (gym time) messages held back by the phones' daily limits go out the next day. */
    public const int HELD_SEND_HOUR = 9;

    public function __construct(public MessageLog $log) {}

    public function handle(): void
    {
        $log = $this->log;
        if ($log->status !== 'QUEUED') {
            return;
        }
        $account = MessagingAccount::sendingFor($log->gym_id, $log->provider, $log->branch_id);
        $ownPhones = $log->channel === 'whatsapp' && $account?->usesOwnPhones();
        if (! $account || (! $ownPhones && ! $account->credentials)) {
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
            if ($ownPhones) {
                $this->sendFromOwnPhones($log, $account);

                return;
            }
            $document = SubscriptionReceipt::documentFor($log->payload);
            $response = $document === null
                ? (new UltraMsgWhatsapp($account))->sendText($log->recipient, (string) $log->body)
                : (new UltraMsgWhatsapp($account))->sendDocument($log->recipient, $document['filename'], $document['contents'], (string) $log->body);
            $sent = UltraMsgWhatsapp::sent($response);
            $log->update($sent ? ['status' => 'SENT', 'provider_message_id' => (string) $response->json('id'), 'error' => null] : ['status' => 'FAILED', 'error' => mb_substr(UltraMsgWhatsapp::errorMessage($response), 0, 500)]);
        } catch (ConnectionException) {
            $log->update(['status' => 'FAILED', 'error' => 'The provider could not be reached.']);
        }
    }

    /**
     * Send through the gateway server from the least used linked phone that still has room today, moving on to the
     * next phone when one is offline. When every connected phone has reached its daily limit the message waits for
     * tomorrow. On this hosting the message is left queued for the cron worker instead.
     */
    private function sendFromOwnPhones(MessageLog $log, MessagingAccount $account): void
    {
        if (WhatsappServer::mode() === WhatsappServer::MODE_HOSTING) {
            // The WhatsApp worker on this hosting picks the message up on its next run (see WhatsappHostingWorker).
            return;
        }
        $server = WhatsappServer::configured();
        if ($server === null) {
            $log->update(['status' => 'FAILED', 'error' => 'The free WhatsApp server is not set up yet.']);

            return;
        }
        $document = SubscriptionReceipt::documentFor($log->payload);
        $tried = [];
        while (($device = WhatsappDevice::availableFor($account, $tried)->first()) !== null) {
            $tried[] = $device->id;
            if ($device->status !== 'connected') {
                $status = $server->status($device);
                $device->forceFill(['last_checked_at' => now(), ...(WhatsappServer::loggedIn($status) ? ['status' => 'connected', 'phone' => WhatsappServer::linkedPhone($status) ?? $device->phone] : [])])->save();
                if ($device->status !== 'connected') {
                    continue;
                }
            }
            $response = $document === null
                ? $server->sendText($device, $log->recipient, (string) $log->body)
                : $server->sendDocument($device, $log->recipient, $document['filename'], $document['contents'], (string) $log->body);
            if (WhatsappServer::ok($response)) {
                $device->recordSent();
                $log->update(['status' => 'SENT', 'whatsapp_device_id' => $device->id, 'provider_message_id' => (string) $response->json('data.Id'), 'error' => null]);

                return;
            }
            if (WhatsappServer::phoneOffline($response)) {
                $device->forceFill(['status' => 'disconnected', 'last_checked_at' => now()])->save();

                continue;
            }
            $log->update(['status' => 'FAILED', 'whatsapp_device_id' => $device->id, 'error' => WhatsappServer::errorMessage($response)]);

            return;
        }

        $fullToday = $account->devices()->where('is_active', true)->where('status', 'connected')->get()->contains(fn (WhatsappDevice $device): bool => ! $device->hasRoomToday());
        if (! $fullToday) {
            $log->update(['status' => 'FAILED', 'error' => 'None of your linked phones is connected. Scan the QR code again in the QR Manager.']);

            return;
        }
        $sendAt = now(AutomaticMessages::TIMEZONE)->addDay()->setTime(self::HELD_SEND_HOUR, 0);
        $place = (int) Cache::increment('whatsapp-held:'.$account->id.':'.$sendAt->toDateString());
        $log->update(['error' => 'Every linked phone reached its daily limit, so this goes out tomorrow.']);
        self::dispatch($log)->delay($sendAt->addSeconds(max(0, $place - 1) * MessageCenter::WHATSAPP_GAP_SECONDS));
    }
}
