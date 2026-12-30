<?php

namespace App\Support;

use App\Models\AccountEvent;
use App\Models\AccountReceipt;
use App\Models\AccountSession;
use App\Models\Coupon;
use App\Models\Enquiry;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountTransactions
{
    /** @param array<string,mixed> $data */
    public function apply(Subscription $subscription, array $data, BranchContext $context): void
    {
        DB::transaction(function () use ($subscription, $data, $context): void {
            $s = (new AccountRegisters([], $context))->subscriptions()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if (AccountEvent::query()->where('operation_token', $data['operation_token'])->where('subscription_id', $s->id)->exists()) {
                return;
            }
            abort_if($s->archived_at || $s->cancelled_at, 422, 'This subscription is closed.');
            $s->load(['member.clientRep', 'member.assignedTrainer', 'membershipPlan', 'creator']);
            $snapshot = AccountRegisters::subscriptionValues($s);
            $op = $data['operation'];
            $actor = request()->user();
            $amount = self::cents($data['amount'] ?? 0);
            $paid = self::cents($s->paid_amount);
            $total = self::cents($s->total_price);
            $written = self::cents($s->written_off);
            $fee = self::cents($data['fee'] ?? 0);
            $meta = $s->account_data ?? [];
            $kind = $op;
            if (in_array($op, ['payment', 'refund', 'write-off'], true)) {
                if (Carbon::parse($data['date'])->isAfter(today())) {
                    throw ValidationException::withMessages(['date' => 'A payment or write-off cannot be recorded in the future.']);
                }
                if ($op === 'refund' && $amount > $paid) {
                    throw ValidationException::withMessages(['amount' => 'Refund cannot exceed the amount paid.']);
                }
                if ($op !== 'refund' && $amount > max(0, $total - $paid - $written)) {
                    throw ValidationException::withMessages(['amount' => 'Amount cannot exceed the outstanding balance.']);
                }
                $receipt = new AccountReceipt(['paid_on' => $data['date'], 'amount' => ($op === 'refund' ? -$amount : $amount) / 100, 'payment_mode' => $data['payment_mode'] ?? 'OTHER', 'note' => $data['note'] ?? null]);
                $receipt->branch_id = $s->branch_id;
                $receipt->subscription_id = $s->id;
                $receipt->created_by = $actor->id;
                $receipt->kind = $op;
                $receipt->data = array_replace($snapshot, ['receipt_tax' => isset($data['receipt_tax']) ? ($op === 'refund' ? -(float) $data['receipt_tax'] : (float) $data['receipt_tax']) : null]);
                $receipt->save();
                if ($op === 'write-off') {
                    $s->written_off = ($written + $amount) / 100;
                } else {
                    $s->paid_amount = ($paid + ($op === 'refund' ? -$amount : $amount)) / 100;
                }
                $s->payment_status = self::cents($s->paid_amount) + self::cents($s->written_off) >= $total ? 'paid' : 'pending';
                $snapshot += ['Receipt No.' => 'REC-'.str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT), 'Receipt Date' => $data['date'], 'Write Off Amount' => $receipt->amount];
            } elseif ($op === 'coupon') {
                $coupon = Coupon::query()->where('gym_id', $context->gymOrFail()->id)->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $s->branch_id))->where('code', $data['coupon_code'])->lockForUpdate()->first();
                $problem = self::couponProblem($coupon, $s, $meta, $total);
                if ($problem !== null) {
                    throw ValidationException::withMessages(['coupon_code' => $problem]);
                }
                abort_if(app(StaffAccess::class)->isStaff() && ! request()->user()->staffProfile->allow_discounting, 403);
                $discount = in_array($coupon->type, CouponOptions::PERCENTAGE_TYPES, true) ? (int) round($total * (float) $coupon->discount / 100) : (in_array($coupon->type, CouponOptions::FLAT_TYPES, true) ? self::cents($coupon->discount) : 0);
                if ($coupon->max_discount) {
                    $discount = min($discount, self::cents($coupon->max_discount));
                }
                if ($total - $discount < $paid + $written || $discount > $total) {
                    throw ValidationException::withMessages(['coupon_code' => 'Coupon discount exceeds the outstanding balance.']);
                }
                $s->total_price = ($total - $discount) / 100;
                $meta['coupon_id'] = $coupon->id;
                unset($meta['tax_amount']);
                if ($coupon->hasInstallments()) {
                    $meta['is_recurring'] = true;
                    $meta['next_payable_amount'] = round(($total - $discount - $paid - $written) / max(1, $coupon->installment_count), 2);
                    $next = Carbon::parse($data['date']);
                    $interval = max(1, $coupon->installment_interval);
                    $meta['next_payable_date'] = match ($coupon->installment_period) {
                        'week' => $next->addWeeks($interval)->toDateString(),'year' => $next->addYearsNoOverflow($interval)->toDateString(),default => $next->addMonthsNoOverflow($interval)->toDateString()
                    };
                }
                $snapshot = array_replace($snapshot, ['coupon_id' => $coupon->id, 'member_id' => $s->enquiry_id, 'Coupon Name' => $coupon->name, 'Coupon Code' => $coupon->code, 'Coupon Type' => CouponOptions::label('type', $coupon->type), 'Coupon Status' => 'Redeemed', 'Coupon Discount' => $discount / 100, 'Total Sale Amount' => $s->total_price, 'Payment Date' => $data['date']]);
                $kind = 'coupon-code-register';
            } elseif (in_array($op, ['freeze', 'extend'], true)) {
                $data['days'] = (int) $data['days'];
                $s->end_date = $s->end_date->addDays($data['days']);
                $s->total_price = ($total + $fee) / 100;
                $kind = $op === 'freeze' ? 'freeze-register' : 'extension-register';
                $snapshot = array_replace($snapshot, ['Freeze Days' => $data['days'], 'Freeze Dates' => $data['date'].' to '.Carbon::parse($data['date'])->addDays($data['days'] - 1)->toDateString(), 'Freezed By' => $actor->name, 'Notes' => $data['note'], 'Freeze Fees' => $fee / 100, 'Extension Done by' => $actor->name, 'No. of Days Added' => $data['days'], 'Extension Date' => $data['date'], 'Extension Fees' => $fee / 100]);
                if ($op === 'freeze') {
                    $meta['freezes'][] = ['from' => $data['date'], 'days' => $data['days']];
                }
            } elseif ($op === 'transfer') {
                $member = (new AccountRegisters([], $context))->members()->where('branch_id', $s->branch_id)->findOrFail($data['member_id']);
                if ($member->id === $s->enquiry_id) {
                    throw ValidationException::withMessages(['member_id' => 'Choose a different member.']);
                }
                $snapshot += ['Transfered From' => $s->member->customer_name, 'Transfered To' => $member->customer_name, 'Transfer Fees' => $fee / 100, 'Transfered By' => $actor->name, 'Transfer On' => $data['date']];
                $s->enquiry_id = $member->id;
                $s->total_price = ($total + $fee) / 100;
                $kind = 'transfer-register';
            } elseif (in_array($op, ['upgrade', 'downgrade'], true)) {
                $plan = MembershipPlan::query()->where('gym_id', $context->gymOrFail()->id)->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $s->branch_id))->findOrFail($data['plan_id']);
                $new = self::cents($data['new_price']);
                if (($op === 'upgrade' && $new < $total) || ($op === 'downgrade' && $new > $total) || $new < $paid + $written) {
                    throw ValidationException::withMessages(['new_price' => 'Check the new price. Refund any excess payment before reducing the price below the settled amount.']);
                }
                $snapshot += ['Upgraded Package' => $plan->name, 'Downgraded Package' => $plan->name, 'Upgraded By' => $actor->name, 'Downgraded By' => $actor->name, 'Old Amount' => $total / 100, 'Upgrade Amount' => ($new - $total) / 100, 'Downgrade Amount' => ($total - $new) / 100, 'Refund' => 0, 'Notes' => $data['note'] ?? ''];
                $s->membership_plan_id = $plan->id;
                $s->plan_name = $plan->name;
                $s->total_price = $new / 100;
                unset($meta['tax_amount']);
                $kind = $op.'-register';
            } elseif ($op === 'bill-amount') {
                $new = self::cents($data['new_price']);
                if ($new < $paid + $written) {
                    throw ValidationException::withMessages(['new_price' => 'The bill amount cannot be lower than the amount already settled. Refund or cancel a receipt first.']);
                }
                $snapshot += ['Old Amount' => $total / 100, 'New Amount' => $new / 100, 'Edited By' => $actor->name];
                $s->total_price = $new / 100;
                $s->payment_status = $paid + $written >= $new ? 'paid' : 'pending';
                unset($meta['tax_amount']);
                $kind = 'bill-amount';
            } elseif (in_array($op, ['cancel', 'delete'], true)) {
                $s->{$op === 'cancel' ? 'cancelled_at' : 'archived_at'} = now();
                if ($op === 'cancel' && ! empty($data['receipt_ids'])) {
                    $voided = AccountReceipt::query()->where('subscription_id', $s->id)->where('kind', 'payment')->whereNull('voided_at')->whereKey($data['receipt_ids'])->lockForUpdate()->get();
                    $voided->each(fn (AccountReceipt $receipt) => $receipt->forceFill(['voided_at' => now()])->save());
                    $s->paid_amount = max(0, $paid - $voided->sum(fn (AccountReceipt $receipt): int => self::cents($receipt->amount))) / 100;
                    $snapshot += ['Cancelled Receipts' => $voided->count()];
                }
                $kind = $op === 'cancel' ? 'cancel-subscription-register' : 'deleted-subscription-register';
                $snapshot += ['Cancelled By' => $actor->name, 'Cancel Date' => $data['date'], 'Deleted By' => $actor->name, 'Deleted Date' => $data['date'], 'Cancel Reason' => $data['note']];
            } elseif ($op === 'record-session') {
                $trainer = User::query()->where('gym_id', $context->gymOrFail()->id)->whereHas('trainerProfile', fn ($q) => $q->atBranches([$s->branch_id])->whereNull('deactivated_at'))->findOrFail($data['trainer_id']);
                $limit = (int) ($meta['sessions'] ?? $s->membershipPlan?->session_count ?? 0);
                $count = AccountSession::query()->where('subscription_id', $s->id)->whereNull('deleted_at')->count();
                if ($limit <= 0 || $count >= $limit || Carbon::parse($data['date'])->lt($s->start_date) || Carbon::parse($data['date'])->gt($s->end_date)) {
                    throw ValidationException::withMessages(['date' => 'No session is available for this subscription on this date.']);
                }
                $session = new AccountSession(['recorded_at' => $data['date'], 'attended' => $data['attended'] ?? false, 'activity' => $data['activity'] ?? null]);
                $session->branch_id = $s->branch_id;
                $session->subscription_id = $s->id;
                $session->trainer_id = $trainer->id;
                $session->recorded_by = $actor->id;
                $session->save();
            }
            $s->account_data = $meta;
            $s->save();
            $event = new AccountEvent(['occurred_on' => $data['date'], 'data' => $snapshot]);
            $event->kind = $kind;
            $event->operation_token = $data['operation_token'];
            $event->branch_id = $s->branch_id;
            $event->subscription_id = $s->id;
            $event->created_by = $actor->id;
            $event->save();
        });
    }

    /**
     * Why the coupon cannot be applied to the subscription, or null when it can.
     *
     * @param  array<string, mixed>  $meta
     */
    private static function couponProblem(?Coupon $coupon, Subscription $s, array $meta, int $total): ?string
    {
        if ($coupon === null) {
            return 'No coupon has this code at this branch.';
        }
        if (! empty($meta['coupon_id'])) {
            return 'A coupon has already been applied to this subscription.';
        }
        $status = $coupon->status;
        if ($status !== 'active') {
            return match ($status) {
                'scheduled' => 'This coupon starts on '.$coupon->starts_on?->format('d M Y').'.',
                'expired' => 'This coupon expired on '.$coupon->expires_on?->format('d M Y').'.',
                default => 'This coupon is deactivated.',
            };
        }
        if ($coupon->membership_plan_id && $coupon->membership_plan_id !== $s->membership_plan_id) {
            return 'This coupon is only for the '.($coupon->membershipPlan?->name ?? 'another').' membership.';
        }
        if ($coupon->fitness_service && ! in_array($coupon->fitness_service, $s->membershipPlan?->categories ?? [], true)) {
            return 'This coupon is only for '.(CouponOptions::fitnessServices()[$coupon->fitness_service] ?? $coupon->fitness_service).' memberships.';
        }
        if ($coupon->member_code && Enquiry::idFromCode((string) preg_replace('/^CL-/i', '', $coupon->member_code)) !== $s->enquiry_id) {
            return 'This coupon is only for member '.$coupon->member_code.'.';
        }
        if ($coupon->min_order && $total < self::cents($coupon->min_order)) {
            return 'This coupon needs a bill of at least ₹'.number_format((float) $coupon->min_order, 2).'.';
        }
        if ($coupon->max_order && $total > self::cents($coupon->max_order)) {
            return 'This coupon is only for bills up to ₹'.number_format((float) $coupon->max_order, 2).'.';
        }
        $hasEarlierSubscription = Subscription::query()->where('enquiry_id', $s->enquiry_id)->whereKeyNot($s->id)->exists();
        if ($coupon->member_type === 'existing' && ! $hasEarlierSubscription) {
            return 'This coupon is only for existing members (with an earlier membership).';
        }
        if ($coupon->member_type === 'new' && $hasEarlierSubscription) {
            return 'This coupon is only for new members (without an earlier membership).';
        }
        $uses = AccountEvent::query()->where('kind', 'coupon-code-register')->where('data->coupon_id', $coupon->id);
        if ($coupon->max_redemptions && (clone $uses)->count() >= $coupon->max_redemptions) {
            return 'This coupon has been used the most times allowed.';
        }
        if ($coupon->max_redemptions_per_member && (clone $uses)->where('data->member_id', $s->enquiry_id)->count() >= $coupon->max_redemptions_per_member) {
            return 'This member has already used this coupon the most times allowed.';
        }

        return null;
    }

    public static function cents(mixed $value): int
    {
        return (int) round((float) $value * 100);
    }
}
