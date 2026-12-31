<?php

namespace App\Support;

use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\WhatsappDevice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * The Laravel side of the WhatsApp worker that runs on this hosting (whatsapp-worker/worker.mjs, started by cron
 * every minute). The worker asks what to do, then for one message at a time, and reports back; the phones' daily
 * limits, which phone takes which message and every status change stay here.
 */
class WhatsappHostingWorker
{
    /** How long a phone waits for the worker to fetch its pairing code before the request lapses. */
    public const int PAIRING_WINDOW_MINUTES = 10;

    /** How long a pairing code can be typed in on the phone before the worker gives up on it. */
    public const int CODE_VALID_MINUTES = 3;

    /** After this long a message picked up by a worker run that never reported back can be picked up again. */
    public const int CLAIM_MINUTES = 10;

    /** Queued messages older than this are failed rather than sent late (yesterday's birthday wish, for example). */
    public const int MAX_WAIT_HOURS = 48;

    /** The private disk a message's file is saved on for the worker to send. */
    public const string DOCUMENT_DISK = 'local';

    /** A worker that has not asked for work for this long is reported as not running. */
    public const int STALE_MINUTES = 10;

    private const string HEARTBEAT_KEY = 'whatsapp-worker:last-run';

    /**
     * What the worker should do this run: link, log out or send for each phone on this hosting.
     *
     * @return array{gap_seconds: int, code_valid_seconds: int, devices: list<array{id: int, action: string, phone?: string}>}
     */
    public static function tasks(): array
    {
        Cache::put(self::HEARTBEAT_KEY, now()->toIso8601String(), now()->addDays(2));
        MessageLog::query()->where('channel', 'whatsapp')->where('provider', 'ultramsg')->where('status', 'QUEUED')
            ->where('created_at', '<', now()->subHours(self::MAX_WAIT_HOURS))
            ->update(['status' => 'FAILED', 'claimed_at' => null, 'error' => 'Not sent within '.self::MAX_WAIT_HOURS.' hours: no linked phone was free to send it.']);

        $tasks = WhatsappDevice::query()->where('driver', WhatsappServer::MODE_HOSTING)->with('account')->orderBy('id')->get()
            ->map(fn (WhatsappDevice $device): ?array => match (true) {
                $device->pending_action !== null => ['id' => $device->id, 'action' => 'logout'],
                $device->isWaitingForCode() => ['id' => $device->id, 'action' => 'pair', 'phone' => (string) $device->pairing_phone],
                $device->status === 'connected' && $device->is_active && $device->hasRoomToday() && self::claimable($device->account)->exists() => ['id' => $device->id, 'action' => 'send'],
                default => null,
            })->filter()->values()->all();

        return ['gap_seconds' => MessageCenter::WHATSAPP_GAP_SECONDS, 'code_valid_seconds' => self::CODE_VALID_MINUTES * 60, 'devices' => $tasks];
    }

    /**
     * When the worker last asked for work, or null if it never has.
     */
    public static function lastRun(): ?Carbon
    {
        $lastRun = Cache::get(self::HEARTBEAT_KEY);

        return is_string($lastRun) ? Carbon::parse($lastRun) : null;
    }

    public static function running(): bool
    {
        return self::lastRun()?->gt(now()->subMinutes(self::STALE_MINUTES)) ?? false;
    }

    /**
     * Pick up the oldest waiting message the phone may send, so no other run sends it too. A message that carries a
     * file (a receipt PDF) comes with the file saved where the worker can read it.
     *
     * @return array{log_id: int, phone: string, body: string, document?: array{path: string, filename: string, mimetype: string}}|null
     */
    public static function next(WhatsappDevice $device): ?array
    {
        if ($device->status !== 'connected' || ! $device->is_active || $device->pending_action !== null || ! $device->hasRoomToday()) {
            return null;
        }
        foreach (self::claimable($device->account)->orderBy('id')->limit(10)->pluck('id') as $id) {
            $claimed = self::claimable($device->account)->whereKey($id)->update(['claimed_at' => now(), 'whatsapp_device_id' => $device->id]);
            if ($claimed === 1) {
                $log = MessageLog::query()->findOrFail($id);
                $message = ['log_id' => $log->id, 'phone' => $log->recipient, 'body' => (string) $log->body];
                $document = SubscriptionReceipt::documentFor($log->payload);
                if ($document !== null) {
                    Storage::disk(self::DOCUMENT_DISK)->put(self::documentPath($log), $document['contents']);
                    $message['document'] = ['path' => Storage::disk(self::DOCUMENT_DISK)->path(self::documentPath($log)), 'filename' => $document['filename'], 'mimetype' => 'application/pdf'];
                }

                return $message;
            }
        }

        return null;
    }

    public static function sent(WhatsappDevice $device, MessageLog $log, ?string $messageId): void
    {
        $log->forceFill(['status' => 'SENT', 'claimed_at' => null, 'whatsapp_device_id' => $device->id, 'provider_message_id' => $messageId, 'error' => null])->save();
        $device->recordSent();
        Storage::disk(self::DOCUMENT_DISK)->delete(self::documentPath($log));
    }

    public static function failed(WhatsappDevice $device, MessageLog $log, string $error): void
    {
        $log->forceFill(['status' => 'FAILED', 'claimed_at' => null, 'whatsapp_device_id' => $device->id, 'error' => mb_substr($error, 0, 500)])->save();
        Storage::disk(self::DOCUMENT_DISK)->delete(self::documentPath($log));
    }

    /**
     * Where a message's file waits for the worker while it is being sent.
     */
    public static function documentPath(MessageLog $log): string
    {
        return 'whatsapp-documents/'.$log->id.'.pdf';
    }

    /**
     * Hand a message back to the queue, e.g. when the phone dropped off before it could be sent.
     */
    public static function release(MessageLog $log): void
    {
        $log->forceFill(['claimed_at' => null, 'whatsapp_device_id' => null])->save();
    }

    public static function pairingCode(WhatsappDevice $device, string $code): void
    {
        $device->forceFill(['pairing_code' => $code, 'pairing_code_at' => now(), 'pairing_error' => null])->save();
    }

    public static function connected(WhatsappDevice $device, ?string $phone): void
    {
        $device->forceFill([
            'status' => 'connected', 'phone' => $phone ?? $device->pairing_phone, 'last_checked_at' => now(),
            'pairing_code' => null, 'pairing_code_at' => null, 'pairing_requested_at' => null, 'pairing_error' => null,
        ])->save();
    }

    public static function pairingFailed(WhatsappDevice $device, string $error): void
    {
        $device->forceFill(['pairing_code' => null, 'pairing_code_at' => null, 'pairing_requested_at' => null, 'pairing_error' => mb_substr($error, 0, 300)])->save();
    }

    /**
     * WhatsApp ended the phone's login (logged out from the phone, or unused for too long).
     */
    public static function loggedOut(WhatsappDevice $device): void
    {
        $device->forceFill(['status' => 'disconnected', 'last_checked_at' => now()])->save();
    }

    /**
     * The worker finished a logout or removal the gym asked for.
     */
    public static function done(WhatsappDevice $device): void
    {
        if ($device->pending_action === 'remove') {
            $device->delete();

            return;
        }
        $device->forceFill(['status' => 'pending', 'phone' => null, 'pending_action' => null])->save();
    }

    /**
     * The waiting third-party WhatsApp messages that go out from this account's phones (the same account
     * MessagingAccount::sendingFor picks), not picked up by another run.
     *
     * @return Builder<MessageLog>
     */
    public static function claimable(MessagingAccount $account): Builder
    {
        $query = MessageLog::query()->where('gym_id', $account->gym_id)->where('channel', 'whatsapp')->where('provider', 'ultramsg')
            ->where('status', 'QUEUED')->where('created_at', '>=', now()->subHours(self::MAX_WAIT_HOURS))
            ->where(fn (Builder $claim): Builder => $claim->whereNull('claimed_at')->orWhere('claimed_at', '<', now()->subMinutes(self::CLAIM_MINUTES)));
        if ($account->branch_id !== null) {
            return $query->where('branch_id', $account->branch_id);
        }
        $branchesWithOwnAccount = MessagingAccount::query()->where('gym_id', $account->gym_id)->where('provider', 'ultramsg')->whereNotNull('branch_id')->get()
            ->filter(fn (MessagingAccount $branchAccount): bool => (bool) $branchAccount->credentials || $branchAccount->usesOwnPhones())->pluck('branch_id');

        return $query->where(fn (Builder $branch): Builder => $branch->whereNull('branch_id')->orWhereNotIn('branch_id', $branchesWithOwnAccount));
    }
}
