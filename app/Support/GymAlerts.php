<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\Gym;
use App\Models\MessageLog;
use App\Models\PlatformSubscription;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The gym's top-bar notifications, worked out from today's data: memberships about to expire,
 * birthdays, new enquiries, follow-ups due and messages that failed.
 *
 * @phpstan-type Alert array{type: string, title: string, body: string, at: Carbon, url: string, action: string}
 */
class GymAlerts
{
    /** Minutes the alerts of a user are kept before they are worked out again. */
    public const int CACHE_MINUTES = 5;

    /** @var array<string, string> */
    public const array TYPES = [
        'expiring' => 'Membership Expiry', 'birthday' => 'Birthday', 'enquiry' => 'New Enquiry',
        'follow_up' => 'Follow Up', 'message' => 'Message Status', 'platform' => 'Software Plan',
    ];

    /**
     * Today's alerts for the branches in scope, newest first.
     *
     * @return Collection<int, Alert>
     */
    public static function for(BranchContext $context, User $user): Collection
    {
        $gym = $context->gym();
        if ($gym === null) {
            return collect();
        }
        $branchIds = $context->inScope()->pluck('id');

        $alerts = Cache::remember('gym-alerts:'.$user->id.':'.$branchIds->implode(',').':'.today()->toDateString(), now()->addMinutes(self::CACHE_MINUTES), fn (): array => array_values(array_filter([
            self::alert('expiring', $count = Subscription::query()->whereIn('branch_id', $branchIds)->aboutToExpire()->count(),
                'Memberships expiring', "{$count} ".str('membership')->plural($count).($count === 1 ? ' ends within ' : ' end within ').Subscription::EXPIRY_WARNING_DAYS.' days and '.($count === 1 ? 'needs' : 'need').' a renewal reminder.',
                today(), route('gym.subscriptions.index', ['status' => ['about_to_expire']]), 'View Subscriptions'),
            self::alert('birthday', $count = Enquiry::query()->whereIn('branch_id', $branchIds)->active()->members()
                ->whereMonth('date_of_birth', today()->month)->whereDay('date_of_birth', today()->day)->count(),
                'Birthdays today', "{$count} ".str('member')->plural($count).($count === 1 ? ' celebrates a birthday today.' : ' celebrate their birthday today.'),
                today(), route('gym.members.birthdays', ['from' => today()->toDateString(), 'to' => today()->toDateString()]), 'Send Wishes'),
            self::alert('enquiry', $count = Enquiry::query()->whereIn('branch_id', $branchIds)->whereDate('created_at', today())->prospects()->count(),
                'New enquiries', "{$count} new ".str('enquiry')->plural($count).' added today.',
                Carbon::parse(Enquiry::query()->whereIn('branch_id', $branchIds)->whereDate('created_at', today())->max('created_at') ?? today()),
                route('gym.enquiries.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()]), 'View Enquiries'),
            self::alert('follow_up', $count = EnquiryFollowUp::query()->inBranches($branchIds)->pending()->whereDate('next_followup_date', today())->count(),
                'Follow ups due', "{$count} follow ".str('up')->plural($count).($count === 1 ? ' is due today.' : ' are due today.'),
                today(), route('gym.follow-ups.index'), 'View Follow Ups'),
            self::alert('message', $count = MessageLog::query()->where('gym_id', $gym->id)->where('status', 'FAILED')->whereDate('created_at', today())->count(),
                'Messages failed', "{$count} SMS or WhatsApp ".str('message')->plural($count).' could not be sent today.',
                Carbon::parse(MessageLog::query()->where('gym_id', $gym->id)->where('status', 'FAILED')->whereDate('created_at', today())->max('updated_at') ?? today()),
                route('gym.whatsapp-gateway.history'), 'View Message Status'),
            $user->hasRole(UserRole::GymOwner) ? self::platformAlert($gym) : null,
        ])));

        return collect($alerts)->map(fn (array $alert): array => [...$alert, 'at' => Carbon::parse($alert['at'])])->sortByDesc('at')->values();
    }

    /**
     * A reminder to the owner when the gym's software plan ends within the warning days or has ended.
     *
     * @return array{type: string, title: string, body: string, at: string, url: string, action: string}|null
     */
    private static function platformAlert(Gym $gym): ?array
    {
        $latest = $gym->latestPlatformSubscription()->first();

        if ($latest === null || $latest->ends_on->gt(today()->addDays(PlatformSubscription::EXPIRING_DAYS))) {
            return null;
        }

        $ended = $latest->ends_on->isBefore(today());
        $body = $ended
            ? "Your {$latest->plan_name} plan ended on {$latest->ends_on->format('d M Y')}. Please renew to keep using the software."
            : "Your {$latest->plan_name} plan ends on {$latest->ends_on->format('d M Y')}. Please renew in time.";

        return self::alert('platform', 1, $ended ? 'Software plan expired' : 'Software plan expiring', $body, today(), route('gym.dashboard'), 'Contact Support');
    }

    /**
     * How many of the alerts arrived since the user last marked them as read.
     *
     * @param  Collection<int, Alert>  $alerts
     */
    public static function unreadCount(Collection $alerts, User $user): int
    {
        return $user->notifications_read_at === null
            ? $alerts->count()
            : $alerts->filter(fn (array $alert): bool => $alert['at']->gt($user->notifications_read_at))->count();
    }

    /**
     * @return array{type: string, title: string, body: string, at: string, url: string, action: string}|null
     */
    private static function alert(string $type, int $count, string $title, string $body, Carbon $at, string $url, string $action): ?array
    {
        return $count === 0 ? null : ['type' => $type, 'title' => $title, 'body' => $body, 'at' => $at->toIso8601String(), 'url' => $url, 'action' => $action];
    }
}
