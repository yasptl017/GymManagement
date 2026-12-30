<?php

namespace App\Models;

use App\Support\AutomaticMessages;
use App\Support\WhatsappHostingWorker;
use App\Support\WhatsappServer;
use Database\Factories\WhatsappDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * A gym's own phone that sends free WhatsApp (no per-message charges), linked by pairing code on this hosting or
 * by QR code to the platform's gateway server. A gym can link several: each sends up to its daily limit, then
 * messages switch to the next phone.
 */
#[Fillable(['name', 'daily_limit', 'is_active'])]
#[Hidden(['token'])]
class WhatsappDevice extends Model
{
    /** @use HasFactory<WhatsappDeviceFactory> */
    use HasFactory;

    /** The most phones one gym or branch login can link. */
    public const int MAX_PER_ACCOUNT = 10;

    /** The daily limit a new phone starts with; a new number should stay around 50 a day. */
    public const int DEFAULT_DAILY_LIMIT = 50;

    /** @var array<string, string> */
    public const array STATUSES = ['pending' => 'Waiting for QR scan', 'connected' => 'Connected', 'disconnected' => 'Disconnected'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'token' => 'encrypted', 'is_active' => 'boolean', 'daily_limit' => 'integer', 'sent_today' => 'integer', 'sent_on' => 'date', 'last_checked_at' => 'datetime',
            'pairing_requested_at' => 'datetime', 'pairing_code_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MessagingAccount, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(MessagingAccount::class, 'messaging_account_id');
    }

    /**
     * Today's date on the gyms' clock, which the daily limits reset on.
     */
    public static function today(): string
    {
        return now(AutomaticMessages::TIMEZONE)->toDateString();
    }

    /**
     * How many messages the phone has sent today.
     */
    public function sentToday(): int
    {
        return $this->sent_on?->toDateString() === self::today() ? $this->sent_today : 0;
    }

    public function hasRoomToday(): bool
    {
        return $this->sentToday() < $this->daily_limit;
    }

    /**
     * Count one more message sent today, starting again from one on a new day.
     */
    public function recordSent(): void
    {
        DB::transaction(function (): void {
            $device = self::query()->lockForUpdate()->findOrFail($this->id);
            $count = $device->sentToday() + 1;
            $device->forceFill(['sent_on' => self::today(), 'sent_today' => $count, 'status' => 'connected'])->save();
            $this->setRawAttributes($device->getAttributes(), true);
        });
    }

    /**
     * The account's switched-on phones that can still send today, least used first so the day's messages are
     * shared out and no single number sends too many in a row.
     *
     * @param  list<int>  $except  phones already tried for this message
     * @return Collection<int, self>
     */
    public static function availableFor(MessagingAccount $account, array $except = []): Collection
    {
        return self::query()->where('messaging_account_id', $account->id)->where('is_active', true)->whereNotIn('id', $except)
            ->orderBy('id')->get()
            ->filter(fn (self $device): bool => $device->hasRoomToday())
            ->sortBy(fn (self $device): array => [$device->status === 'connected' ? 0 : 1, $device->sentToday(), $device->id])
            ->values();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->pending_action === 'remove' => 'Removing...',
            $this->pending_action === 'logout' => 'Logging out...',
            $this->isWaitingForCode() => 'Getting pairing code...',
            $this->pairingCodeValid() !== null => 'Enter the pairing code',
            $this->status === 'pending' && $this->driver === WhatsappServer::MODE_HOSTING => 'Not linked',
            default => self::STATUSES[$this->status] ?? $this->status,
        };
    }

    /**
     * Whether the phone is linked on this hosting by pairing code (rather than by QR code to a gateway server).
     */
    public function onHosting(): bool
    {
        return $this->driver === WhatsappServer::MODE_HOSTING;
    }

    /**
     * Whether a pairing code was asked for and the worker has not fetched it yet.
     */
    public function isWaitingForCode(): bool
    {
        return $this->onHosting() && $this->status !== 'connected' && filled($this->pairing_phone) && $this->pairing_code === null
            && $this->pairing_requested_at?->gt(now()->subMinutes(WhatsappHostingWorker::PAIRING_WINDOW_MINUTES)) === true;
    }

    /**
     * The pairing code to type on the phone, while it can still be used.
     */
    public function pairingCodeValid(): ?string
    {
        return $this->status !== 'connected' && $this->pairing_code !== null && $this->pairing_code_at?->gt(now()->subMinutes(WhatsappHostingWorker::CODE_VALID_MINUTES)) === true
            ? $this->pairing_code : null;
    }
}
