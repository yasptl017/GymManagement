<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\AccountReceipt;
use App\Models\CenterAnnouncement;
use App\Models\StaffAttendance;
use App\Models\StaffTarget;
use App\Models\TrainerAttendance;
use App\Models\TrainerLeaveRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AccountPayrollCalculator
{
    /** @return Collection<int,User> */
    public function employees(BranchContext $context, string $type): Collection
    {
        $ids = $context->branches()->pluck('id');

        return $context->gymOrFail()->staff()->where('role', $type === 'trainer' ? UserRole::Trainer : UserRole::Staff)
            ->whereHas($type === 'trainer' ? 'trainerProfile' : 'staffProfile', function ($q) use ($type, $ids): void {
                $q->whereNull('deactivated_at');
                if ($type === 'trainer') {
                    $q->whereIn('branch_id', $ids);
                } else {
                    $q->whereHas('branches', fn ($q) => $q->whereIn('branches.id', $ids));
                }
            })->with(['staffProfile', 'trainerProfile'])->orderBy('name')->get();
    }

    /** @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    public function calculate(User $user, Carbon $from, Carbon $to, BranchContext $context, array $overrides = []): array
    {
        $trainer = $user->hasRole(UserRole::Trainer);
        $profile = $trainer ? $user->trainerProfile : $user->staffProfile;
        $branchIds = $context->branches()->pluck('id');
        $days = (int) $from->diffInDays($to) + 1;
        $visits = ($trainer ? TrainerAttendance::query() : StaffAttendance::query())->where('user_id', $user->id)->whereIn('branch_id', $branchIds)->whereBetween('checked_in_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->orderBy('checked_in_at')->get()->groupBy(fn ($v) => $v->checked_in_at->toDateString());
        $holidays = CenterAnnouncement::query()->whereIn('branch_id', $branchIds)->where('is_holiday', true)->where('is_active', true)->whereBetween('event_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get()->pluck('event_at')->map(fn ($d) => $d->toDateString());
        $leaves = $trainer ? TrainerLeaveRequest::query()->where('trainer_id', $user->id)->whereIn('branch_id', $branchIds)->where('status', 'approved')->whereNull('cancelled_at')->where('start_date', '<=', $to)->where('end_date', '>=', $from)->get() : collect();
        $present = 0;
        $absent = 0;
        $late = 0;
        $paidLeaves = 0;
        $holidayCount = 0;
        $settings = $context->selected()?->profile['payroll'] ?? [];
        $grace = (int) ($settings[$trainer ? 'trainer_grace' : 'staff_grace'] ?? 0);
        for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
            $key = $date->toDateString();
            $shifts = $profile?->working_hours[strtolower($date->format('l'))] ?? [];
            $off = ! empty($profile?->working_hours) && empty($shifts);
            if ($holidays->contains($key) || $off) {
                $holidayCount++;
            }
            if ($visits->has($key)) {
                $present++;
                $start = $shifts[0]['from'] ?? null;
                if ($start && $visits[$key]->first()->checked_in_at->gt(Carbon::parse($key.' '.$start)->addMinutes($grace))) {
                    $late++;
                }

                continue;
            }
            if ($holidays->contains($key) || $off) {
                continue;
            }
            $leave = $leaves->first(fn ($l) => $l->start_date->lte($date) && $l->end_date->gte($date));
            $credit = $leave && $leave->type === 'paid' ? ($leave->mode === 'full' ? 1 : 0.5) : 0;
            $paidLeaves += $credit;
            $absent += 1 - $credit;
        }
        $basic = (float) ($overrides['basic'] ?? $profile?->basic_pay ?? 0);
        $period = $profile?->pay_period ?? 'month';
        $rate = match ($period) {
            'day' => $basic,'week' => $basic / 7,default => $basic / $from->daysInMonth
        };
        $base = round($rate * $days, 2);
        $deduct = ($profile?->deduct_absent ?? false) ? round($rate * $absent, 2) : 0;
        $deduct += round($late * (float) ($profile?->late_penalty ?? 0), 2);
        $receipts = AccountReceipt::query()->whereIn('branch_id', $branchIds)->where('kind', 'payment')->whereNull('voided_at')->where('created_by', $user->id)->whereBetween('paid_on', [$from, $to])->with('subscription.membershipPlan')->get();
        $targets = StaffTarget::query()->whereIn('branch_id', $branchIds)->where('user_id', $user->id)->where('year', $from->year)->where('month', $from->month)->get();
        $pt = 0;
        $sales = 0;
        foreach ($targets as $target) {
            $eligible = $receipts->filter(function ($r) use ($target): bool {
                $isPt = in_array('personal_training', $r->subscription?->membershipPlan?->categories ?? [], true);

                return match ($target->target_type) {
                    'PT' => $isPt,'GT' => ! $isPt,'NEWPT' => $isPt && ! $r->subscription->is_renewal,'NEWGT' => ! $isPt && ! $r->subscription->is_renewal,'RENPT' => $isPt && $r->subscription->is_renewal,'RENGT' => ! $isPt && $r->subscription->is_renewal,default => true
                };
            })->where('branch_id', $target->branch_id)->sum('amount');
            $level = collect($target->levels)->filter(fn ($l) => (float) $l['target'] <= $eligible)->sortByDesc(fn ($l) => (float) $l['target'])->first();
            $commission = $level ? ($target->commission_type === 'PC' ? $eligible * (float) $level['commission'] / 100 : (float) $level['commission']) : 0;
            if (in_array($target->target_type, ['PT', 'NEWPT', 'RENPT'], true)) {
                $pt += $commission;
            } else {
                $sales += $commission;
            }
        }
        $bonus = (float) ($overrides['bonus'] ?? 0);

        return ['user_id' => $user->id, 'name' => $user->name, 'paid_days' => $days - $absent, 'present' => $present, 'absent' => $absent, 'late' => $late, 'paid_leaves' => $paidLeaves, 'holidays' => $holidayCount, 'basic' => $basic, 'base_salary' => $base, 'pt_commission' => round($pt, 2), 'sales_commission' => round($sales, 2), 'bonus' => $bonus, 'deduction' => $deduct, 'payable' => max(0, round($base + $pt + $sales + $bonus - $deduct, 2))];
    }
}
