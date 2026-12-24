<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\MemberAttendance;
use App\Models\StaffAttendance;
use App\Models\TrainerAttendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class AttendanceReports
{
    /** @param array<string, mixed> $filters */
    public function __construct(public array $filters, private BranchContext $branches) {}

    /** @return list<int> */
    private function branchIds(): array
    {
        return $this->branches->inScope()->pluck('id')->all();
    }

    public function from(): Carbon
    {
        return Carbon::parse($this->filters['from'])->startOfDay();
    }

    public function to(): Carbon
    {
        return Carbon::parse($this->filters['to'])->endOfDay();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->filters[$key] ?? $default;
    }

    /** @param Builder<Model> $query */
    public function visits(Builder $query, bool $dateRange = true): void
    {
        $query->whereIn('branch_id', $this->branchIds());
        if ($dateRange && ! $this->get('all_data')) {
            $query->whereBetween('checked_in_at', [$this->from(), $this->to()]);
        }
    }

    /** @return Builder<Enquiry> */
    public function members(): Builder
    {
        $query = Enquiry::query()->whereIn('branch_id', $this->branches->branches()->pluck('id')->all());
        if (app(StaffAccess::class)->isStaff() && request()->user()->staffProfile?->only_his_clients) {
            $query->where('client_rep_id', request()->user()->id);
        }

        return $query;
    }

    /** @return Builder<StaffAttendance>|Builder<TrainerAttendance>|Builder<MemberAttendance> */
    public function team(): Builder
    {
        $type = $this->get('report');
        $permission = match ($type) {
            'staff_attendance' => 'staff.view',
            'trainer_attendance' => 'trainers.view',
            default => 'members.view',
        };
        abort_if(app(StaffAccess::class)->isStaff() && ! app(StaffAccess::class)->has($permission), 403);

        $query = match ($type) {
            'staff_attendance' => StaffAttendance::query()->with(['user', 'branch'])
                ->whereHas('user', fn (Builder $user) => $user->where('gym_id', $this->branches->gymOrFail()->id)),
            'trainer_attendance' => TrainerAttendance::query()->with(['trainer', 'branch'])
                ->whereHas('trainer', fn (Builder $user) => $user->where('gym_id', $this->branches->gymOrFail()->id)),
            default => MemberAttendance::query()->with(['member', 'branch'])
                ->whereIn('enquiry_id', $this->members()->select('id'))
                ->whereHas('member', fn (Builder $member) => $member->whereColumn('enquiries.branch_id', '!=', 'member_attendances.branch_id')),
        };
        $this->visits($query);
        if ($this->get('entity')) {
            $query->where($type === 'multi_gym_attendance' ? 'enquiry_id' : 'user_id', $this->get('entity'));
        }

        return $query;
    }

    /** @param Builder<MemberAttendance> $query */
    public function matchingVisits(Builder $query): void
    {
        $this->visits($query);
        if ($this->get('current_traffic') || $this->get('present_checkin')) {
            $query->whereNull('checked_out_at')->whereBetween('checked_in_at', [today(), now()]);
        }
        if ($parts = $this->get('daypart')) {
            $query->where(function (Builder $query) use ($parts): void {
                foreach ($parts as $part) {
                    [$from, $to] = match ($part) {
                        'morning' => ['00:00:00', '11:59:59'],
                        'afternoon' => ['12:00:00', '16:59:59'],
                        default => ['17:00:00', '23:59:59'],
                    };
                    $query->orWhere(fn (Builder $visit) => $visit->whereTime('checked_in_at', '>=', $from)->whereTime('checked_in_at', '<=', $to));
                }
            });
        }
    }

    /** @return Builder<Enquiry> */
    public function clients(): Builder
    {
        $query = $this->members()
            ->with(['branch', 'subscriptions' => fn ($subscriptions) => $subscriptions->whereIn('branch_id', $this->branches->branches()->pluck('id')->all())->orderByDesc('end_date'),
                'attendances' => function ($visits): void {
                    $this->matchingVisits($visits->getQuery());
                    $visits->with('branch')->orderByDesc('checked_in_at')->orderByDesc('id')->limit(1);
                }])
            ->withCount(['attendances as checkin_count' => fn (Builder $visits) => $this->matchingVisits($visits)])
            ->withMax(['attendances as latest_checkin' => fn (Builder $visits) => $this->matchingVisits($visits)], 'checked_in_at');

        if ($search = $this->get('search')) {
            $query->where(fn (Builder $member) => $member
                ->where('customer_first_name', 'like', '%'.$search.'%')
                ->orWhere('customer_last_name', 'like', '%'.$search.'%')
                ->orWhereRaw("concat(customer_first_name, ' ', coalesce(customer_last_name, '')) like ?", ['%'.$search.'%'])
                ->orWhere('mobile', 'like', '%'.$search.'%')
                ->orWhere('customer_email', 'like', '%'.$search.'%'));
        }
        if ($genders = $this->get('gender')) {
            $query->whereIn('gender', $genders);
        }
        if ($levels = $this->get('level')) {
            $query->whereIn('fitness_level', $levels);
        }
        if ($ages = $this->get('age')) {
            $query->where(function (Builder $query) use ($ages): void {
                foreach ($ages as $age) {
                    [$lower, $upper] = array_map('intval', explode('-', $age));
                    $query->orWhere(fn (Builder $member) => $member->whereDate('date_of_birth', '>', today()->subYears($upper + 1))->whereDate('date_of_birth', '<=', today()->subYears($lower)));
                }
            });
        }

        $absent = $this->get('not_visit_2_weeks') || $this->get('irregular_member') || $this->get('irregular_by_date');
        if ($absent) {
            $query->whereIn('branch_id', $this->branchIds())->whereHas('subscriptions');
            foreach (['not_visit_2_weeks' => 14, 'irregular_member' => 3, 'irregular_by_date' => null] as $key => $days) {
                if ($this->get($key)) {
                    $query->whereDoesntHave('attendances', function (Builder $visits) use ($days): void {
                        $visits->whereIn('branch_id', $this->branches->branches()->pluck('id')->all())
                            ->whereBetween('checked_in_at', [$days === null ? $this->from() : today()->subDays($days), $days === null ? $this->to() : now()]);
                    });
                }
            }
            if ($this->get('irregular_member') || $this->get('irregular_by_date')) {
                $query->whereHas('subscriptions', fn (Builder $plan) => $plan->active());
            }
        } else {
            $query->whereHas('attendances', fn (Builder $visits) => $this->matchingVisits($visits));
        }
        if ($this->get('visit_2_weeks')) {
            $query->whereHas('attendances', function (Builder $visits): void {
                $this->visits($visits, false);
                $visits->whereBetween('checked_in_at', [today()->subDays(14), now()]);
            });
        }
        if ($this->get('current_traffic') || $this->get('present_checkin')) {
            $query->whereHas('attendances', fn (Builder $visits) => $this->matchingVisits($visits));
        }
        $statuses = $this->get('subscription_status', []);
        if (count($statuses) === 1) {
            if ($statuses[0] === 'active') {
                $query->whereHas('subscriptions', fn (Builder $plan) => $plan->active());
            } else {
                $query->whereDoesntHave('subscriptions', fn (Builder $plan) => $plan->active());
            }
        }
        if ($this->get('balance_payment') || $this->get('membership_plan') || $this->get('category') || $this->get('present_checkin')) {
            $query->whereHas('subscriptions', function (Builder $plan): void {
                $plan->whereIn('branch_id', $this->branches->branches()->pluck('id')->all());
                if ($this->get('balance_payment')) {
                    $plan->whereColumn('total_price', '>', 'paid_amount');
                }
                if ($this->get('membership_plan')) {
                    $plan->where('membership_plan_id', $this->get('membership_plan'));
                }
                if ($this->get('category')) {
                    $plan->whereHas('membershipPlan', fn (Builder $membership) => $membership->whereJsonContains('categories', $this->get('category')));
                }
                if ($present = $this->get('present_checkin')) {
                    $plan->where(function (Builder $query) use ($present): void {
                        foreach ($present as $status) {
                            $query->orWhere(fn (Builder $subscription) => match ($status) {
                                'expired' => $subscription->expired(),
                                'about_to_expire' => $subscription->aboutToExpire(),
                                default => $subscription->whereColumn('total_price', '>', 'paid_amount'),
                            });
                        }
                    });
                }
            });
        }

        return $query->orderByDesc('checkin_count')->orderByDesc('latest_checkin')->orderBy('id');
    }
}
