<?php

namespace App\Support;

use App\Jobs\SendLoggedMessage;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The SMS and third-party WhatsApp messages of a gym: who a bulk message goes to, queuing it and its history.
 */
class MessageCenter
{
    /** @var array<string, string> */
    public const array STAFF_GROUPS = ['trainers' => 'All Trainers', 'staff' => 'All Staff Members'];

    /** @var array<string, string> */
    public const array STATUSES = ['QUEUED' => 'Queued', 'SENT' => 'Sent', 'FAILED' => 'Failed'];

    /** @var array<string, string> */
    public const array SOURCES = ['BULK' => 'Bulk Message', 'TEST' => 'Test Message', 'RESEND' => 'Resent'];

    /** The pause between two third-party WhatsApp messages, which keeps the linked number from being blocked. */
    public const int WHATSAPP_GAP_SECONDS = 20;

    /**
     * @return array<string, string>
     */
    public static function audiences(): array
    {
        return [...NotificationAudience::GROUPS, ...self::STAFF_GROUPS];
    }

    /**
     * The phone numbers of everyone in a group at the given branches, one entry per distinct number.
     *
     * @param  Collection<int, int>  $branchIds
     * @return Collection<int, array{enquiry_id: ?int, branch_id: ?int, phone: string, name: string}>
     */
    public static function recipients(Gym $gym, string $group, Collection $branchIds): Collection
    {
        if (isset(self::STAFF_GROUPS[$group])) {
            $relation = $group === 'trainers' ? 'trainerProfile' : 'staffProfile';
            $people = $gym->staff()->whereHas($relation)->with($relation)->get()
                ->map(fn (User $user): array => ['enquiry_id' => null, 'branch_id' => null, 'phone' => (string) ($user->{$relation}->country_code.$user->{$relation}->mobile), 'name' => $user->name]);
        } else {
            $people = NotificationAudience::query($group, null, $branchIds)->get(['id', 'branch_id', 'customer_first_name', 'customer_last_name', 'country_code', 'mobile'])
                ->map(fn (Enquiry $client): array => ['enquiry_id' => $client->id, 'branch_id' => $client->branch_id, 'phone' => (string) ($client->country_code.$client->mobile), 'name' => $client->customer_name]);
        }

        return $people->map(fn (array $person): array => [...$person, 'phone' => WhatsappCloudApi::normalizePhone($person['phone'])])
            ->filter(fn (array $person): bool => strlen($person['phone']) >= 10 && strlen($person['phone']) <= 15)
            ->unique('phone')->values();
    }

    /**
     * Logs one message per recipient and queues them, spacing WhatsApp messages apart.
     *
     * @param  Collection<int, array{enquiry_id: ?int, branch_id: ?int, phone: string, name: string}>  $recipients
     * @param  string|null  $body  the message, where {name} becomes each recipient's first name and {gym} the gym's name
     * @param  array<string, mixed>  $payload
     * @param  callable(array{enquiry_id: ?int, branch_id: ?int, phone: string, name: string}): array<string, mixed>|null  $perRecipient  payload additions for one recipient
     * @return string the batch id
     */
    public static function queue(Gym $gym, string $channel, string $source, Collection $recipients, ?string $body, array $payload, User $sender, ?callable $perRecipient = null): string
    {
        $personal = fn (array $person): ?string => $body === null ? null : str_replace(['{name}', '{gym}'], [strtok($person['name'], ' ') ?: $person['name'], $gym->name], $body);
        $batch = (string) Str::uuid();
        $provider = $channel === 'sms' ? 'msg91' : 'ultramsg';
        $logs = DB::transaction(fn (): Collection => $recipients->map(fn (array $person): MessageLog => $gym->messageLogs()->create([
            'branch_id' => $person['branch_id'], 'enquiry_id' => $person['enquiry_id'], 'created_by' => $sender->id,
            'channel' => $channel, 'provider' => $provider, 'source' => $source, 'batch' => $batch,
            'recipient' => $person['phone'], 'recipient_name' => $person['name'], 'body' => $personal($person),
            'payload' => $perRecipient ? array_replace_recursive($payload, $perRecipient($person)) : $payload,
            'status' => 'QUEUED', 'credits' => $channel === 'sms' ? self::smsCredits((string) $personal($person)) : 0,
        ])));
        self::dispatch($logs, $channel);

        return $batch;
    }

    /** @var array<string, list<string>> */
    public const array RESEND_RULES = ['scope' => ['required', 'in:selected,today,yesterday,failed'], 'ids' => ['required_if:scope,selected', 'array', 'max:500'], 'ids.*' => ['integer']];

    /**
     * Re-queues the gym's chosen failed messages, or those of today, yesterday or all of them.
     *
     * @param  list<int>  $ids
     */
    public static function requeueFailed(Gym $gym, string $channel, string $scope, array $ids): int
    {
        $query = MessageLog::query()->where('gym_id', $gym->id)->where('channel', $channel)->where('status', 'FAILED');
        match ($scope) {
            'selected' => $query->whereKey($ids),
            'today' => $query->whereDate('created_at', today()),
            'yesterday' => $query->whereDate('created_at', today()->subDay()),
            default => $query,
        };

        return self::resend($query->limit(1000)->get());
    }

    /**
     * Puts failed messages back in the queue.
     *
     * @param  Collection<int, MessageLog>  $logs
     */
    public static function resend(Collection $logs): int
    {
        $failed = $logs->where('status', 'FAILED')->values();
        $failed->each(fn (MessageLog $log): bool => $log->update(['status' => 'QUEUED', 'error' => null]));
        foreach ($failed->groupBy('channel') as $channel => $channelLogs) {
            self::dispatch($channelLogs->values(), (string) $channel);
        }

        return $failed->count();
    }

    /**
     * @param  Collection<int, MessageLog>  $logs
     */
    private static function dispatch(Collection $logs, string $channel): void
    {
        foreach ($logs->values() as $index => $log) {
            SendLoggedMessage::dispatch($log)->delay($channel === 'whatsapp' ? now()->addSeconds($index * self::WHATSAPP_GAP_SECONDS) : null);
        }
    }

    /**
     * SMS credits for a message: one per 160 characters, or per 153 once it is split into parts.
     */
    public static function smsCredits(string $body): int
    {
        $length = mb_strlen($body);

        return $length <= 160 ? 1 : (int) ceil($length / 153);
    }

    /**
     * Sent and failed counts for today and the last days.
     *
     * @return array{today: array{total: int, success: int, failed: int}, recent: array{total: int, success: int, failed: int}}
     */
    public static function stats(Gym $gym, string $channel, int $days): array
    {
        $count = function (string $from) use ($gym, $channel): array {
            $rows = $gym->messageLogs()->where('channel', $channel)->where('created_at', '>=', $from)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            return ['total' => (int) $rows->sum(), 'success' => (int) ($rows['SENT'] ?? 0), 'failed' => (int) ($rows['FAILED'] ?? 0)];
        };

        return ['today' => $count(today()->toDateTimeString()), 'recent' => $count(today()->subDays($days)->toDateTimeString())];
    }

    /**
     * A gym's messages of one channel with the history page's filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<MessageLog>
     */
    public static function history(Gym $gym, string $channel, array $filters): Builder
    {
        return MessageLog::query()->where('gym_id', $gym->id)->where('channel', $channel)
            ->when($filters['batches'] ?? null, fn (Builder $query, string $kind): Builder => $kind === 'bulk' ? $query->where('source', 'BULK') : $query->where('source', '!=', 'BULK'))
            ->when($filters['batch'] ?? null, fn (Builder $query, string $batch): Builder => $query->where('batch', $batch))
            ->when($filters['source'] ?? null, fn (Builder $query, string $source): Builder => $query->where('source', $source))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from): Builder => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to): Builder => $query->whereDate('created_at', '<=', $to))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where(fn (Builder $match): Builder => $match->where('recipient', 'like', '%'.$search.'%')->orWhere('recipient_name', 'like', '%'.$search.'%')));
    }
}
