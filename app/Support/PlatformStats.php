<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\AccountReceipt;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MemberAttendance;
use App\Models\PlatformSubscription;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Figures across every gym on the platform, for the super admin.
 *
 * @phpstan-type GymRow array{branches: int, members: int, live_members: int, memberships_sold: int, enquiries: int, collected: float, check_ins: int, staff: int, last_activity: ?Carbon}
 */
class PlatformStats
{
    /**
     * Each gym's figures, keyed by gym id. Counts and money of the period are limited to the dates given.
     *
     * @param  Collection<int, int>  $gymIds
     * @return Collection<int, GymRow>
     */
    public static function perGym(Collection $gymIds, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $gymOfBranch = Branch::query()->whereIn('gym_id', $gymIds)->pluck('gym_id', 'id');
        $branchIds = $gymOfBranch->keys()->all();
        $byGym = function (Collection $perBranch) use ($gymOfBranch): Collection {
            return $perBranch->groupBy(fn ($value, $branchId) => $gymOfBranch[$branchId] ?? 0, true)->map(fn (Collection $values) => $values->sum());
        };
        $inPeriod = fn (Builder $query, string $column) => $query
            ->when($from, fn (Builder $query) => $query->whereDate($column, '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate($column, '<=', $to));
        $countByBranch = fn (Builder $query): Collection => $query->whereIn('branch_id', $branchIds)
            ->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->toBase()->pluck('total', 'branch_id')->map(fn ($total): int => (int) $total);

        $branches = $byGym($gymOfBranch->map(fn (): int => 1));
        $members = $byGym($countByBranch(Enquiry::query()->members()));
        $liveMembers = $byGym($countByBranch(Enquiry::query()->active()->whereHas('subscriptions', fn (Builder $query) => $query->active())));
        $sold = $byGym($countByBranch($inPeriod(Subscription::query(), 'created_at')));
        $enquiries = $byGym($countByBranch($inPeriod(Enquiry::query(), 'created_at')));
        $checkIns = $byGym($countByBranch($inPeriod(MemberAttendance::query(), 'checked_in_at')));
        $collected = $byGym((new GymFigures($branchIds))->collected($from, $to));
        $lastActivity = Enquiry::query()->whereIn('branch_id', $branchIds)->selectRaw('branch_id, MAX(created_at) AS latest')->groupBy('branch_id')->toBase()->pluck('latest', 'branch_id')
            ->groupBy(fn ($latest, $branchId) => $gymOfBranch[$branchId] ?? 0, true)->map(fn (Collection $dates) => $dates->filter()->max());
        $staff = User::query()->whereIn('gym_id', $gymIds)->whereIn('role', [UserRole::Staff->value, UserRole::Trainer->value])
            ->selectRaw('gym_id, COUNT(*) AS total')->groupBy('gym_id')->toBase()->pluck('total', 'gym_id');

        return $gymIds->mapWithKeys(fn (int $gymId): array => [$gymId => [
            'branches' => (int) ($branches[$gymId] ?? 0),
            'members' => (int) ($members[$gymId] ?? 0),
            'live_members' => (int) ($liveMembers[$gymId] ?? 0),
            'memberships_sold' => (int) ($sold[$gymId] ?? 0),
            'enquiries' => (int) ($enquiries[$gymId] ?? 0),
            'collected' => round((float) ($collected[$gymId] ?? 0), 2),
            'check_ins' => (int) ($checkIns[$gymId] ?? 0),
            'staff' => (int) ($staff[$gymId] ?? 0),
            'last_activity' => isset($lastActivity[$gymId]) ? Carbon::parse($lastActivity[$gymId]) : null,
        ]]);
    }

    /**
     * Month by month for the last months, oldest first: new gyms, memberships sold, money collected by all gyms
     * and what the platform was paid.
     *
     * @return list<array{label: string, title: string, gyms: int, memberships: int, collected: float, platform: float}>
     */
    public static function monthly(int $months = 12): array
    {
        $rows = [];

        foreach (range($months - 1, 0) as $ago) {
            $start = today()->startOfMonth()->subMonths($ago);
            $end = $start->copy()->endOfMonth();
            $rows[] = [
                'label' => $start->format('M'),
                'title' => $start->format('F Y'),
                'gyms' => Gym::query()->whereBetween('created_at', [$start, $end->copy()->endOfDay()])->count(),
                'memberships' => Subscription::query()->whereBetween('created_at', [$start, $end->copy()->endOfDay()])->count(),
                'collected' => round((float) AccountReceipt::query()->whereNull('voided_at')->whereIn('kind', ['payment', 'refund'])
                    ->whereDate('paid_on', '>=', $start)->whereDate('paid_on', '<=', $end)->sum('amount'), 2),
                'platform' => round((float) PlatformSubscription::query()->whereNull('cancelled_at')->whereBetween('created_at', [$start, $end->copy()->endOfDay()])->sum('amount'), 2),
            ];
        }

        return $rows;
    }
}
