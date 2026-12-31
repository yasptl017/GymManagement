<?php

namespace App\Support;

use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\MessagingAccount;
use App\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The automatic SMS (MSG91) and WhatsApp (linked number) messages switched on in each gym's settings:
 * birthdays, balances, expiries, irregular members, class reminders, new enquiries and new bills.
 * Run hourly; each message goes once, from its time of day (India time) on, as recorded by its automation key.
 */
class AutomaticMessages
{
    /** Days after the end of a membership that the After Expiry message goes. */
    public const int AFTER_EXPIRY_DAYS = 3;

    /** Days without a visit after which an active member counts as irregular. */
    public const int IRREGULAR_DAYS = 7;

    /** The clock the automation times (07:30 AM, 11:00 AM...) and dates follow: the gyms are in India. */
    public const string TIMEZONE = 'Asia/Kolkata';

    /** How far back new enquiries and bills are greeted, so switching an automation on does not message old clients. */
    public const int EVENT_WINDOW_HOURS = 24;

    /**
     * Queue every message that is due, and return how many were queued per channel.
     *
     * @return array{sms: int, whatsapp: int}
     */
    public static function run(?CarbonInterface $now = null): array
    {
        $now = Carbon::instance($now ?? now())->setTimezone(self::TIMEZONE);
        $queued = ['sms' => 0, 'whatsapp' => 0];

        $accounts = MessagingAccount::query()->whereIn('provider', ['msg91', 'ultramsg'])->whereNotNull('gym_id')->with(['gym', 'branch'])->get();
        $isReady = fn (MessagingAccount $account): bool => $account->gym !== null && ($account->provider === 'msg91'
            ? MessageCenter::smsConfigured($account->gym, $account->branch)
            : MessageCenter::whatsappConnected($account->gym, $account->branch));
        $ownAccountBranches = $accounts->filter(fn (MessagingAccount $account): bool => $account->branch_id !== null && $isReady($account))
            ->groupBy(fn (MessagingAccount $account): string => $account->gym_id.':'.$account->provider)
            ->map(fn (Collection $branchAccounts) => $branchAccounts->pluck('branch_id')->all());
        foreach ($accounts as $account) {
            $channel = $account->provider === 'msg91' ? 'sms' : 'whatsapp';
            $gym = $account->gym;
            if (! $isReady($account)) {
                continue;
            }
            $branchesElsewhere = $ownAccountBranches[$account->gym_id.':'.$account->provider] ?? [];
            $isForAccount = fn (array $message): bool => $account->branch_id !== null
                ? $message['client']->branch_id === $account->branch_id
                : ! in_array($message['client']->branch_id, $branchesElsewhere, true);

            $settings = MessagingOptions::withDefaults($account->settings ?? [], $channel === 'whatsapp');
            foreach ($settings['automations'] as $automation) {
                $template = $settings['templates'][$automation] ?? null;
                if (blank($template) || ! self::isDue($automation, $now)) {
                    continue;
                }
                $queued[$channel] += self::send($gym, $channel, $automation, $template, self::messages($automation, $gym, $now)->filter($isForAccount)->values());
            }
        }

        return $queued;
    }

    /**
     * Whether an automation's time of day has come; event messages are always due.
     */
    public static function isDue(string $automation, CarbonInterface $now): bool
    {
        $time = MessagingOptions::AUTOMATIONS[$automation]['time'] ?? null;
        $local = Carbon::instance($now)->setTimezone(self::TIMEZONE);

        return $time === null || $local->greaterThanOrEqualTo(Carbon::parse($local->toDateString().' '.$time, self::TIMEZONE));
    }

    /**
     * Who gets an automation today: each with a key that makes the message unique, and the values of its text.
     *
     * @return Collection<int, array{key: string, client: Enquiry, plan: ?string, end_date: ?string, balance: ?string}>
     */
    public static function messages(string $automation, Gym $gym, CarbonInterface $now): Collection
    {
        $branchIds = $gym->branches()->pluck('id');
        $now = Carbon::instance($now)->setTimezone(self::TIMEZONE);
        $today = Carbon::parse($now->toDateString());
        $since = $now->copy()->setTimezone(config('app.timezone'))->subHours(self::EVENT_WINDOW_HOURS);
        $clients = fn (Builder $query) => $query->whereNull('deactivated_at')->whereNotNull('mobile');
        $subscriptions = fn (): Builder => Subscription::query()->whereIn('branch_id', $branchIds)->whereNull('renewed_at')
            ->whereHas('member', $clients)->with('member');
        $forSubscription = fn (string $key) => fn (Subscription $subscription): array => [
            'key' => $key, 'client' => $subscription->member, 'plan' => $subscription->plan_name,
            'end_date' => $subscription->end_date->format('d M Y'), 'balance' => '₹'.$subscription->balance,
        ];
        $forClient = fn (Enquiry $client, string $key): array => ['key' => $key, 'client' => $client, 'plan' => null, 'end_date' => null, 'balance' => null];

        return match ($automation) {
            'birthday' => Enquiry::query()->whereIn('branch_id', $branchIds)->tap($clients)->members()
                ->whereMonth('date_of_birth', $today->month)->whereDay('date_of_birth', $today->day)->get()
                ->map(fn (Enquiry $client): array => $forClient($client, $client->id.':'.$today->year)),
            'balance_due' => $subscriptions()->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)
                ->whereRaw('total_price - paid_amount - written_off > 0')->get()
                ->map(fn (Subscription $subscription): array => $forSubscription($subscription->id.':'.$today->format('o-W'))($subscription)),
            'on_expiry' => $subscriptions()->whereDate('end_date', $today)->get()
                ->map(fn (Subscription $subscription): array => $forSubscription((string) $subscription->id)($subscription)),
            'before_expiry' => $subscriptions()->whereDate('end_date', $today->copy()->addDays(Subscription::EXPIRY_WARNING_DAYS))->get()
                ->map(fn (Subscription $subscription): array => $forSubscription((string) $subscription->id)($subscription)),
            'after_expiry' => $subscriptions()->whereDate('end_date', $today->copy()->subDays(self::AFTER_EXPIRY_DAYS))
                ->whereDoesntHave('member.subscriptions', fn (Builder $query) => $query->whereDate('end_date', '>=', $today))->get()
                ->map(fn (Subscription $subscription): array => $forSubscription((string) $subscription->id)($subscription)),
            'irregular_member' => Enquiry::query()->whereIn('branch_id', $branchIds)->tap($clients)
                ->whereHas('subscriptions', fn (Builder $query) => $query->active()->whereDate('start_date', '<=', $today->copy()->subDays(self::IRREGULAR_DAYS)))
                ->whereDoesntHave('attendances', fn (Builder $query) => $query->where('checked_in_at', '>=', $today->copy()->subDays(self::IRREGULAR_DAYS)))
                ->withMax('attendances', 'checked_in_at')->get()
                ->map(fn (Enquiry $client): array => $forClient($client, $client->id.':'.($client->attendances_max_checked_in_at ? Carbon::parse($client->attendances_max_checked_in_at)->toDateString() : 'never'))),
            'class_reminder' => ClassBooking::query()->whereIn('branch_id', $branchIds)->whereDate('class_date', $today->copy()->addDay())
                ->whereNull('cancelled_at')->whereNull('deleted_at')->whereHas('member', $clients)->with(['member', 'batch'])->get()
                ->map(fn (ClassBooking $booking): array => [...$forClient($booking->member, (string) $booking->id), 'plan' => $booking->batch?->name ?? $booking->plan_name]),
            'enquiry' => Enquiry::query()->whereIn('branch_id', $branchIds)->tap($clients)->prospects()
                ->where('created_at', '>=', $since)->whereDate('enquiry_date', '>=', $today->copy()->subDay())->get()
                ->map(fn (Enquiry $client): array => $forClient($client, (string) $client->id)),
            'subscription' => $subscriptions()->where('created_at', '>=', $since)
                ->whereDate('invoice_date', '>=', $today->copy()->subDay())->get()
                ->map(fn (Subscription $subscription): array => $forSubscription((string) $subscription->id)($subscription)),
            default => collect(),
        };
    }

    /**
     * Send WhatsApp Reminders from a register: the gym's balance due or expiry template, filled in for each picked subscription.
     *
     * @param  Collection<int, Subscription>  $subscriptions
     */
    public static function remind(Gym $gym, string $automation, Collection $subscriptions): int
    {
        $account = MessagingAccount::for($gym, 'ultramsg', MessageCenter::senderBranch());
        $template = MessagingOptions::withDefaults($account->settings ?? [], true)['templates'][$automation] ?? null;
        if (blank($template)) {
            return 0;
        }
        $run = (string) Str::uuid();

        return self::send($gym, 'whatsapp', $automation, $template, $subscriptions
            ->filter(fn (Subscription $subscription): bool => $subscription->member !== null && filled($subscription->member->mobile))
            ->map(fn (Subscription $subscription): array => [
                'key' => 'manual:'.$run.':'.$subscription->id, 'client' => $subscription->member, 'plan' => $subscription->plan_name,
                'end_date' => $subscription->end_date->format('d M Y'), 'balance' => '₹'.$subscription->balance,
            ])->values());
    }

    /**
     * Queue the messages not sent before; an SMS carries the MSG91 template, a WhatsApp the filled-in text.
     *
     * @param  Collection<int, array{key: string, client: Enquiry, plan: ?string, end_date: ?string, balance: ?string}>  $messages
     */
    private static function send(Gym $gym, string $channel, string $automation, string $template, Collection $messages): int
    {
        $messages = $messages->map(fn (array $message): array => [...$message, 'automation_key' => "{$gym->id}:{$channel}:{$automation}:{$message['key']}"]);
        $sent = MessageLog::query()->whereIn('automation_key', $messages->pluck('automation_key'))->pluck('automation_key')->flip();
        $messages = $messages->reject(fn (array $message): bool => $sent->has($message['automation_key']));
        if ($messages->isEmpty()) {
            return 0;
        }

        return MessageCenter::queueAutomatic($gym, $channel, $messages->map(function (array $message) use ($gym, $channel, $template): array {
            $values = [
                'name' => strtok($message['client']->customer_name, ' ') ?: $message['client']->customer_name,
                'plan' => (string) $message['plan'], 'end_date' => (string) $message['end_date'], 'balance' => (string) $message['balance'], 'gym' => $gym->name,
            ];

            return [
                'enquiry_id' => $message['client']->id, 'branch_id' => $message['client']->branch_id,
                'phone' => (string) ($message['client']->country_code.$message['client']->mobile), 'name' => $message['client']->customer_name,
                'automation_key' => $message['automation_key'],
                'body' => $channel === 'whatsapp' ? str_replace(array_map(fn (string $key): string => '{'.$key.'}', array_keys($values)), array_values($values), $template) : null,
                'payload' => $channel === 'sms' ? ['template_id' => $template, 'variables' => array_filter($values)] : [],
            ];
        })->values());
    }
}
