<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Jobs\SendLoggedMessage;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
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
    public const array STAFF_GROUPS = [
        'trainers' => 'All Trainers', 'active_trainers' => 'All Active Trainers', 'inactive_trainers' => 'All Inactive Trainers', 'star_trainers' => 'All Star Trainers',
        'staff' => 'All Staff Members', 'active_staff' => 'All Active Staff Members', 'inactive_staff' => 'All Inactive Staff Members',
    ];

    /** @var array<string, string> */
    public const array STATUSES = ['QUEUED' => 'Queued', 'SENT' => 'Sent', 'FAILED' => 'Failed'];

    /** @var array<string, string> */
    public const array SOURCES = ['BULK' => 'Bulk Message', 'TEST' => 'Test Message', 'RESEND' => 'Resent', 'PROFILE' => 'Member Profile', 'AUTOMATION' => 'Automatic Message', 'MANUAL' => 'Sent from a List'];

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
            $relation = str_contains($group, 'trainers') ? 'trainerProfile' : 'staffProfile';
            $people = $gym->staff()->whereHas($relation, fn ($profiles) => match (true) {
                str_starts_with($group, 'active_') => $profiles->whereNull('deactivated_at'),
                str_starts_with($group, 'inactive_') => $profiles->whereNotNull('deactivated_at'),
                $group === 'star_trainers' => $profiles->whereNull('deactivated_at')->where('is_star', true),
                default => $profiles,
            })->whereHas($relation, fn ($profiles) => $relation === 'trainerProfile'
                ? $profiles->atBranches($branchIds)
                : $profiles->whereHas('branches', fn ($branches) => $branches->whereIn('branches.id', $branchIds)))
                ->with($relation)->get()
                ->map(fn (User $user): array => ['enquiry_id' => null, 'branch_id' => null, 'phone' => (string) ($user->{$relation}->country_code.$user->{$relation}->mobile), 'name' => $user->name]);
        } else {
            return self::clientRecipients(NotificationAudience::query($group, null, $branchIds)->get(['id', 'branch_id', 'customer_first_name', 'customer_last_name', 'country_code', 'mobile']));
        }

        return self::phoneable($people);
    }

    /**
     * Mobile numbers typed in by hand (one per line or comma separated), as Manual Input sends to them.
     *
     * @return Collection<int, array{enquiry_id: ?int, branch_id: ?int, phone: string, name: string}>
     */
    public static function manualRecipients(string $numbers): Collection
    {
        return self::phoneable(collect(preg_split('/[\s,;]+/', $numbers, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $phone): array => ['enquiry_id' => null, 'branch_id' => null, 'phone' => $phone, 'name' => '']));
    }

    /**
     * The groups a bulk message can go to, each with how many distinct numbers it reaches.
     *
     * @param  Collection<int, int>  $branchIds
     * @return array<string, string>
     */
    public static function audiencesWithCounts(Gym $gym, Collection $branchIds): array
    {
        return collect(self::audiences())->map(fn (string $label, string $group): string => $label.' ('.self::recipients($gym, $group, $branchIds)->count().')')->all();
    }

    /**
     * The phone numbers of the given clients, one entry per distinct number.
     *
     * @param  Collection<int, Enquiry>  $clients
     * @return Collection<int, array{enquiry_id: ?int, branch_id: ?int, phone: string, name: string}>
     */
    public static function clientRecipients(Collection $clients): Collection
    {
        return self::phoneable($clients->map(fn (Enquiry $client): array => [
            'enquiry_id' => $client->id, 'branch_id' => $client->branch_id, 'phone' => (string) ($client->country_code.$client->mobile), 'name' => $client->customer_name,
        ]));
    }

    /**
     * Whether the gym has saved its MSG91 key, so SMS can be sent.
     */
    public static function smsConfigured(Gym $gym, ?Branch $branch = null): bool
    {
        $account = MessagingAccount::for($gym, 'msg91', $branch ?? self::senderBranch());

        return $account->exists && $account->credential('auth_key') !== null;
    }

    /**
     * Whether the gym can send third-party WhatsApp: its own linked phones, or an UltraMsg instance.
     */
    public static function whatsappConnected(Gym $gym, ?Branch $branch = null): bool
    {
        $account = MessagingAccount::for($gym, 'ultramsg', $branch ?? self::senderBranch());

        return $account->exists && (($account->credential('token') !== null && filled($account->setting('instance_id'))) || $account->usesOwnPhones());
    }

    /**
     * The branch whose own login is signed in, which sends from and sees only that branch's messaging.
     */
    public static function senderBranch(): ?Branch
    {
        return app(BranchContext::class)->loginBranch();
    }

    /**
     * Limit message logs to those the signed-in user may see: all of the gym's for the owner, only their
     * branches' for anyone else.
     *
     * @param  Builder<MessageLog>  $query
     * @return Builder<MessageLog>
     */
    public static function visibleLogs(Builder $query): Builder
    {
        $context = app(BranchContext::class);

        if ($context->gym() === null || request()->user()?->hasRole(UserRole::GymOwner)) {
            return $query;
        }

        return $query->whereIn('branch_id', $context->branches()->pluck('id'));
    }

    /**
     * Normalized, valid and distinct phone numbers.
     *
     * @template TPerson of array{enquiry_id: ?int, branch_id: ?int, phone: string, name: string}
     *
     * @param  Collection<int, TPerson>  $people
     * @return Collection<int, TPerson>
     */
    private static function phoneable(Collection $people): Collection
    {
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
            'branch_id' => $person['branch_id'] ?? self::senderBranch()?->id, 'enquiry_id' => $person['enquiry_id'], 'created_by' => $sender->id,
            'channel' => $channel, 'provider' => $provider, 'source' => $source, 'batch' => $batch,
            'recipient' => $person['phone'], 'recipient_name' => $person['name'], 'body' => $personal($person),
            'payload' => $perRecipient ? array_replace_recursive($payload, $perRecipient($person)) : $payload,
            'status' => 'QUEUED', 'credits' => $channel === 'sms' ? self::smsCredits((string) $personal($person)) : 0,
        ])));
        self::dispatch($logs, $channel);

        return $batch;
    }

    /**
     * Queue automatic messages, each with its own text or template values and the key that keeps it from going twice.
     *
     * @param  Collection<int, array{enquiry_id: int, branch_id: int, phone: string, name: string, automation_key: string, body: ?string, payload: array<string, mixed>}>  $messages
     */
    public static function queueAutomatic(Gym $gym, string $channel, Collection $messages): int
    {
        $batch = (string) Str::uuid();
        $logs = DB::transaction(fn (): Collection => self::phoneable($messages)->map(function (array $message) use ($gym, $channel, $batch): MessageLog {
            $log = $gym->messageLogs()->make([
                'branch_id' => $message['branch_id'], 'enquiry_id' => $message['enquiry_id'], 'channel' => $channel,
                'provider' => $channel === 'sms' ? 'msg91' : 'ultramsg', 'source' => 'AUTOMATION', 'batch' => $batch,
                'recipient' => $message['phone'], 'recipient_name' => $message['name'], 'body' => $message['body'], 'payload' => $message['payload'],
                'status' => 'QUEUED', 'credits' => $channel === 'sms' ? 1 : 0,
            ]);
            $log->automation_key = $message['automation_key'];
            $log->save();

            return $log;
        }));
        self::dispatch($logs, $channel);

        return $logs->count();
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
        $query = self::visibleLogs(MessageLog::query()->where('gym_id', $gym->id)->where('channel', $channel)->where('status', 'FAILED'));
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
            $rows = self::visibleLogs($gym->messageLogs()->getQuery())->where('channel', $channel)->where('created_at', '>=', $from)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

            return ['total' => (int) $rows->sum(), 'success' => (int) ($rows['SENT'] ?? 0), 'failed' => (int) ($rows['FAILED'] ?? 0)];
        };

        return ['today' => $count(today()->toDateTimeString()), 'recent' => $count(today()->subDays($days)->toDateTimeString())];
    }

    /**
     * How many of the gym's messages of one channel are queued, sent and failed, with the history page's other
     * filters applied, for its status tabs.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int> every status key plus 'all'
     */
    public static function statusCounts(Gym $gym, string $channel, array $filters): array
    {
        $rows = self::history($gym, $channel, [...$filters, 'status' => null])->reorder()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = collect(self::STATUSES)->map(fn (string $label, string $status): int => (int) ($rows[$status] ?? 0))->all();

        return ['all' => array_sum($counts), ...$counts];
    }

    /**
     * A gym's messages of one channel with the history page's filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<MessageLog>
     */
    public static function history(Gym $gym, string $channel, array $filters): Builder
    {
        return self::visibleLogs(MessageLog::query()->where('gym_id', $gym->id)->where('channel', $channel))
            ->when($filters['batches'] ?? null, fn (Builder $query, string $kind): Builder => $kind === 'bulk' ? $query->where('source', 'BULK') : $query->where('source', '!=', 'BULK'))
            ->when($filters['batch'] ?? null, fn (Builder $query, string $batch): Builder => $query->where('batch', $batch))
            ->when($filters['source'] ?? null, fn (Builder $query, string $source): Builder => $query->where('source', $source))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from): Builder => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to): Builder => $query->whereDate('created_at', '<=', $to))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where(fn (Builder $match): Builder => $match->where('recipient', 'like', '%'.$search.'%')->orWhere('recipient_name', 'like', '%'.$search.'%')));
    }
}
