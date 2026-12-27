<?php

namespace App\Support;

use App\Models\AccountEvent;
use App\Models\AccountReceipt;
use App\Models\AccountSession;
use App\Models\Enquiry;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AccountRegisters
{
    /** @param array<string,mixed> $filters */
    public function __construct(public array $filters, private BranchContext $context) {}

    /** @return Builder<Enquiry> */
    public function members(): Builder
    {
        $q = Enquiry::query()->whereIn('branch_id', $this->context->branches()->pluck('id'));
        if (app(StaffAccess::class)->isStaff() && request()->user()->staffProfile?->only_his_clients) {
            $q->where('client_rep_id', request()->user()->id);
        }
        if ($s = $this->filters['search'] ?? null) {
            $q->where(fn ($q) => $q->where('customer_first_name', 'like', '%'.$s.'%')->orWhere('customer_last_name', 'like', '%'.$s.'%')->orWhere('mobile', 'like', '%'.$s.'%')->orWhere('customer_email', 'like', '%'.$s.'%'));
        }
        if ($g = $this->filters['gender'] ?? null) {
            $q->where('gender', $g);
        }
        if ($rep = $this->filters['client_rep'] ?? null) {
            $q->where('client_rep_id', $rep);
        }
        if ($trainer = $this->filters['assigned_trainer'] ?? null) {
            $q->where('assigned_trainer_id', $trainer);
        }

        return $q;
    }

    /**
     * @param  bool  $byCreator  false when Created By belongs to the receipt instead of the subscription
     * @return Builder<Subscription>
     */
    public function subscriptions(bool $byCreator = true): Builder
    {
        $q = Subscription::query()->whereIn('branch_id', $this->context->inScope()->pluck('id'));
        $search = $this->filters['search'] ?? null;
        $invoice = is_string($search) && preg_match('/^(?:INV-)?0*(\d+)$/i', trim($search), $match) ? (int) $match[1] : null;
        $q->where(function (Builder $scope) use ($invoice): void {
            $scope->whereIn('enquiry_id', $this->members()->select('id'));
            if ($invoice) {
                $scope->orWhere(fn (Builder $byInvoice) => $byInvoice->whereKey($invoice)->whereIn('enquiry_id', (new self(array_diff_key($this->filters, ['search' => true]), $this->context))->members()->select('id')));
            }
        });
        if ($p = $this->filters['plan_id'] ?? null) {
            $q->where('membership_plan_id', $p);
        }
        if ($p = $this->filters['payment_status'] ?? null) {
            $q->where('payment_status', $p);
        }
        if ($p = $this->filters['status'] ?? null) {
            $p === 'cancelled' ? $q->whereNotNull('cancelled_at') : $q->{$p}();
        }
        if ($this->filters['bounced'] ?? false) {
            $q->where('is_bounced', true);
        }
        if ($batch = $this->filters['batch_id'] ?? null) {
            $q->whereHas('member', fn (Builder $member) => $member->where('batch_id', $batch));
        }
        if ($service = $this->filters['service'] ?? null) {
            $q->whereHas('membershipPlan', fn (Builder $plan) => $plan->whereJsonContains('categories', $service));
        }
        if ($byCreator && ($creator = $this->filters['created_by'] ?? null)) {
            $q->where('created_by', $creator);
        }
        if ($type = $this->filters['sub_type'] ?? null) {
            $type === 'free' ? $q->where('total_price', 0) : $q->where('total_price', '>', 0);
        }
        if ($type = $this->filters['service_type'] ?? null) {
            $q->where(function (Builder $scope) use ($type): void {
                $pt = fn (Builder $plan) => $plan->whereJsonContains('categories', MembershipPlanOptions::PersonalTrainingCategory);
                $type === 'pt' ? $scope->whereHas('membershipPlan', $pt) : $scope->whereDoesntHave('membershipPlan', $pt);
            });
        }
        if ($type = $this->filters['course_type'] ?? null) {
            $type === 'free' ? $q->where('total_price', 0) : $q->where('total_price', '>', 0);
        }
        if ($type = $this->filters['customer_type'] ?? null) {
            $paid = fn (Builder $member) => $member->whereHas('subscriptions', fn (Builder $other) => $other->where('total_price', '>', 0));
            $q->whereHas('member', fn (Builder $member) => $type === 'member' ? $paid($member) : $member->whereDoesntHave('subscriptions', fn (Builder $other) => $other->where('total_price', '>', 0)));
        }

        return $q;
    }

    /** @return Builder<Model> */
    public function query(string $register): Builder
    {
        abort_unless(isset(AccountOptions::REGISTERS[$register]), 404);
        $subs = $this->subscriptions(! in_array($register, ['receipt-register', 'advance-receipt-register', 'cash-register', 'tax-register', 'write-off-register', 'receipt-register-log'], true));
        $date = 'invoice_date';
        if (in_array($register, ['receipt-register', 'advance-receipt-register', 'cash-register', 'tax-register', 'write-off-register'], true)) {
            $q = AccountReceipt::query()->whereIn('branch_id', $this->context->inScope()->pluck('id'))->whereIn('subscription_id', $subs->select('id'))->whereNull('voided_at')->with(['subscription.member', 'subscription.membershipPlan', 'creator']);
            $q->whereIn('kind', $register === 'write-off-register' ? ['write-off'] : ['payment', 'refund']);
            if ($register === 'cash-register') {
                $q->where('payment_mode', 'CH');
            }
            if ($register === 'advance-receipt-register') {
                $q->whereHas('subscription', fn (Builder $sub) => $sub->whereColumn('subscriptions.start_date', '>', 'account_receipts.paid_on'));
            }
            if ($mode = $this->filters['payment_mode'] ?? null) {
                $q->where('payment_mode', $mode);
            }
            if ($status = $this->filters['receipt_status'] ?? null) {
                $q->where('kind', $status === 'cancel' ? 'refund' : 'payment');
            }
            $this->filterReceiptCreator($q);
            $date = 'paid_on';
        } elseif (in_array($register, ['recorded-session-register', 'deleted-session-register'], true)) {
            $q = AccountSession::query()->whereIn('branch_id', $this->context->inScope()->pluck('id'))->whereIn('subscription_id', $subs->select('id'))->with(['subscription.member', 'trainer', 'recorder']);
            $register === 'deleted-session-register' ? $q->whereNotNull('deleted_at') : $q->whereNull('deleted_at');
            if ($trainer = $this->filters['trainer_id'] ?? null) {
                $q->where('trainer_id', $trainer);
            }
            if (($attended = $this->filters['attended'] ?? null) !== null) {
                $q->where('attended', $attended === '1');
            }
            if ($actor = $this->filters['actor_id'] ?? null) {
                $q->where('recorded_by', $actor);
            }
            $date = $register === 'deleted-session-register' ? 'deleted_at' : 'recorded_at';
        } elseif (in_array($register, ['deleted-subscription-register', 'cancel-subscription-register', 'transfer-register', 'freeze-register', 'upgrade-register', 'extension-register', 'downgrade-register', 'receipt-register-log', 'coupon-code-register'], true)) {
            $q = AccountEvent::query()->whereIn('branch_id', $this->context->inScope()->pluck('id'))->where('kind', $register)
                ->whereIn('subscription_id', $subs->select('id'))->with(['subscription.member', 'creator']);
            if ($actor = $this->filters['actor_id'] ?? null) {
                $q->where('created_by', $actor);
            }
            if ($register === 'receipt-register-log') {
                $this->filterReceiptCreator($q);
                if ($mode = $this->filters['payment_mode'] ?? null) {
                    $q->where('data->Mode', AccountOptions::PAYMENT_MODES[$mode] ?? $mode);
                }
            }
            if (($coupon = $this->filters['coupon_id'] ?? null) && $register === 'coupon-code-register') {
                $q->where('data->coupon_id', (int) $coupon);
            }
            $date = 'occurred_on';
        } else {
            $q = $subs->whereNull('archived_at')->whereNull('cancelled_at')->with(['member.clientRep', 'member.assignedTrainer', 'membershipPlan', 'creator'])->withCount(['accountSessions' => fn ($q) => $q->whereNull('deleted_at')]);
            if (in_array($register, ['expired-membership-register', 'expired-session-register'], true)) {
                match ($this->filters['expiry'] ?? 'expired') {
                    'to_be_expired' => $q->aboutToExpire(),
                    'bounced' => $q->where('is_bounced', true),
                    default => $q->expired(),
                };
                $date = 'end_date';
            }
            if ($register === 'subscriptions-register' && ($this->filters['date_by'] ?? null) === 'start_date') {
                $date = 'start_date';
            }
            if ($register === 'session-register' && ($trainer = $this->filters['trainer_id'] ?? null)) {
                $q->whereHas('member', fn (Builder $member) => $member->where('assigned_trainer_id', $trainer));
            }
            if (in_array($register, ['session-register', 'expired-session-register'], true)) {
                $q->where(fn ($q) => $q->where('account_data->sessions', '>', 0)->orWhereHas('membershipPlan', fn ($q) => $q->where('session_count', '>', 0)));
            }
            if ($register === 'balance-due-register') {
                $q->whereRaw('total_price > paid_amount + written_off');
                $date = 'invoice_date';
            }
            if ($register === 'trial-register') {
                $q->where(fn ($q) => $q->where('account_data->is_trial', true)->orWhereHas('membershipPlan', fn ($q) => $q->where('is_free_trial', true)));
            }
            if ($register === 'course-orders') {
                $q->where('account_data->is_course', true);
            }
            if ($register === 'recurring-payments-register') {
                $q->where('account_data->is_recurring', true);
            }
        }
        if ($from = $this->filters['from'] ?? null) {
            $q->whereDate($date, '>=', $from);
        }
        if ($to = $this->filters['to'] ?? null) {
            $q->whereDate($date, '<=', $to);
        }

        return $q->orderByDesc($date)->orderByDesc('id');
    }

    /**
     * Created By on a receipt register means the person who added the receipt, not the subscription.
     *
     * @param  Builder<Model>  $query
     */
    private function filterReceiptCreator(Builder $query): void
    {
        if ($creator = $this->filters['created_by'] ?? null) {
            $query->where('created_by', $creator);
        }
    }

    /**
     * The balance still owed on the subscriptions in scope, linked from the receipt registers.
     */
    public function balanceDue(): float
    {
        $filters = array_intersect_key($this->filters, array_flip(['search', 'gender', 'client_rep']));

        return (float) (new self($filters, $this->context))->subscriptions()->whereNull('archived_at')->whereNull('cancelled_at')
            ->selectRaw('COALESCE(SUM(CASE WHEN total_price > paid_amount + written_off THEN total_price - paid_amount - written_off ELSE 0 END), 0) AS due')
            ->value('due');
    }

    /** @return array<string,mixed> */
    public static function subscriptionValues(Subscription $s): array
    {
        $meta = $s->account_data ?? [];
        $tax = $meta['tax_amount'] ?? null;
        $balance = max(0, round((float) $s->total_price - (float) $s->paid_amount - (float) $s->written_off, 2));

        return [
            'Invoice No.' => $s->invoice_number, 'Invoice No..' => $s->invoice_number, 'Invoice Date' => $s->invoice_date?->toDateString(),
            'Customer Id.' => 'CL-'.$s->enquiry_id, 'Customer Name' => $s->member?->customer_name, 'Plan Name' => $s->plan_name,
            'Package Name' => $s->plan_name, 'Subscription Name' => $s->plan_name, 'Course Name' => $s->plan_name,
            'Start Date' => $s->start_date?->toDateString(), 'End Date' => $s->end_date?->toDateString(),
            'Plan Status' => $s->cancelled_at ? 'Cancelled' : ($s->archived_at ? 'Deleted' : ucfirst($s->status)),
            'Net Sale Amount' => $tax === null ? 'Not recorded' : number_format((float) $s->total_price - (float) $tax, 2, '.', ''),
            'GST' => $tax === null ? 'Not recorded' : number_format((float) $tax, 2, '.', ''),
            'Total Sale Amount' => $s->total_price, 'Sale Amount' => $s->total_price, 'Total Bill Amount' => $s->total_price, 'Total Price' => $s->total_price,
            'Paid Price' => $s->paid_amount, 'Balance Price' => $balance, 'Balance Amount' => $balance, 'Total Balance Amount' => $balance,
            'Balance Due Date' => $meta['balance_due_date'] ?? '—', 'Payment Status' => ucfirst($s->payment_status),
            'Client Rep' => $s->member?->clientRep?->name, 'Client Rep.' => $s->member?->clientRep?->name,
            'Trainer Name' => $s->member?->assignedTrainer?->name, 'Assign Trainer' => $s->member?->assignedTrainer?->name,
            'Assign on' => $s->created_at?->toDateString(), 'Subscription Type' => ($meta['is_trial'] ?? false) ? 'Trial' : 'Membership',
            'Sessions' => ($s->account_sessions_count ?? 0).' / '.($meta['sessions'] ?? $s->membershipPlan?->session_count ?? 0),
            'Validity' => $s->start_date?->toDateString().' – '.$s->end_date?->toDateString(), 'Purchase Date' => $s->invoice_date?->toDateString(),
            'Next Payable Amount' => $meta['next_payable_amount'] ?? '—', 'Next Payable Date' => $meta['next_payable_date'] ?? '—',
        ];
    }

    /** @return array{cells: array<string, mixed>, subscription_id: ?int, member_id: ?int, id: int, model: string} */
    public function row(Model $item): array
    {
        $s = $item instanceof Subscription ? $item : $item->subscription;
        $cells = $s ? self::subscriptionValues($s) : [];
        if ($item instanceof AccountReceipt) {
            $tax = $item->data['receipt_tax'] ?? null;
            $cells = array_replace($cells, $item->data ?? [], [
                'Receipt No.' => 'REC-'.str_pad((string) $item->id, 6, '0', STR_PAD_LEFT),
                'Receipt Date' => $item->paid_on->toDateString(), 'Receipt Date.' => $item->paid_on->toDateString(),
                'Receipt Created Date' => $item->created_at->toDateString(), 'Receipt added by' => $item->creator?->name, 'Added by' => $item->creator?->name,
                'Mode' => AccountOptions::PAYMENT_MODES[$item->payment_mode] ?? $item->payment_mode,
                'Receipt Paid Amount' => $item->amount, 'Write Off Amount' => $item->amount,
                'Total TAX Amount' => $tax === null ? 'Not recorded' : $tax,
            ]);
        } elseif ($item instanceof AccountEvent) {
            $cells = array_replace($cells, $item->data);
        } elseif ($item instanceof AccountSession) {
            $cells = array_replace($cells, ['Record Date' => $item->recorded_at->format('Y-m-d H:i'), 'Deduct Date-Time' => $item->recorded_at->format('Y-m-d H:i'), 'Trainer Name' => $item->trainer?->name, 'Trainer' => $item->trainer?->name, 'Action Taken By' => $item->recorder?->name, 'Activity' => $item->activity, 'Client Show/No Show' => $item->attended ? 'Show' : 'No Show', 'Show/No Show' => $item->attended ? 'Show' : 'No Show', 'Service' => $item->service, 'Class' => $item->class_name, 'Deleted On' => $item->deleted_at?->format('Y-m-d H:i'), 'Delete Source' => 'Gym panel']);
        }

        return ['cells' => $cells, 'subscription_id' => $s?->id, 'member_id' => $s?->enquiry_id, 'id' => $item->id, 'model' => class_basename($item)];
    }
}
