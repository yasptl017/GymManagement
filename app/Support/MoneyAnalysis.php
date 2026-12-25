<?php

namespace App\Support;

use App\Models\AccountExpense;
use App\Models\AccountPayroll;
use App\Models\AccountReceipt;
use App\Models\MembershipPlan;
use App\Models\StaffTarget;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Money figures of the analysis pages: collections, billing, subscriptions, expenses and profit.
 *
 * Collections are payments less refunds, never voided ones. Billing is what subscriptions were sold
 * for by invoice date, leaving out deleted ones. Rows are loaded light and added up here so the same
 * figures read the same on every page.
 */
class MoneyAnalysis
{
    /** @var list<int>|null */
    private ?array $ptPlanIds = null;

    /** @var list<int>|null */
    private ?array $trialPlanIds = null;

    /**
     * @param  list<int>  $branchIds
     */
    public function __construct(private readonly array $branchIds, private readonly int $gymId) {}

    /**
     * Collections with what they were paid for.
     *
     * @param  array{client_rep?: int|string|null, bill_rep?: int|null}  $filters
     * @return Collection<int, array{amount: float, paid_on: string, payment_mode: string, renewal: bool, pt: bool, source: string, gender: ?string, client_rep_id: ?int, bill_rep_id: ?int, recorded_by: ?int, enquiry_id: int, subscription_id: int}>
     */
    public function receipts(?Carbon $from, ?Carbon $to, array $filters = []): Collection
    {
        $ptPlans = $this->ptPlanIds();

        return AccountReceipt::query()
            ->join('subscriptions', 'subscriptions.id', '=', 'account_receipts.subscription_id')
            ->join('enquiries', 'enquiries.id', '=', 'subscriptions.enquiry_id')
            ->whereIn('account_receipts.branch_id', $this->branchIds)
            ->whereNull('account_receipts.voided_at')
            ->whereIn('account_receipts.kind', ['payment', 'refund'])
            ->when($from, fn (Builder $query) => $query->whereDate('account_receipts.paid_on', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('account_receipts.paid_on', '<=', $to))
            ->tap(fn (Builder $query) => $this->staffFilters($query, $filters))
            ->toBase()
            ->get([
                'account_receipts.amount', 'account_receipts.paid_on', 'account_receipts.payment_mode', 'account_receipts.created_by as recorded_by',
                'subscriptions.id as subscription_id', 'subscriptions.is_renewal', 'subscriptions.membership_plan_id', 'subscriptions.created_by as bill_rep_id',
                'enquiries.id as enquiry_id', 'enquiries.source_promotion', 'enquiries.gender', 'enquiries.client_rep_id',
            ])
            ->map(fn (object $row): array => [
                'amount' => round((float) $row->amount, 2),
                'paid_on' => Carbon::parse($row->paid_on)->toDateString(),
                'payment_mode' => (string) $row->payment_mode,
                'renewal' => (bool) $row->is_renewal,
                'pt' => in_array((int) $row->membership_plan_id, $ptPlans, true),
                'source' => (string) $row->source_promotion,
                'gender' => $row->gender,
                'client_rep_id' => $row->client_rep_id === null ? null : (int) $row->client_rep_id,
                'bill_rep_id' => $row->bill_rep_id === null ? null : (int) $row->bill_rep_id,
                'recorded_by' => $row->recorded_by === null ? null : (int) $row->recorded_by,
                'enquiry_id' => (int) $row->enquiry_id,
                'subscription_id' => (int) $row->subscription_id,
            ]);
    }

    /**
     * Subscriptions sold (by invoice date) with their client, leaving out deleted ones.
     *
     * @param  array{client_rep?: int|string|null, bill_rep?: int|null, gender?: ?string, plan?: ?int, batch?: ?int, status?: ?string, cancelled?: ?bool}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function subscriptions(?Carbon $from, ?Carbon $to, array $filters = []): Collection
    {
        $ptPlans = $this->ptPlanIds();
        $trialPlans = $this->trialPlanIds();
        $basePrices = MembershipPlan::query()->where('gym_id', $this->gymId)->pluck('price', 'id');

        $rows = Subscription::query()
            ->join('enquiries', 'enquiries.id', '=', 'subscriptions.enquiry_id')
            ->whereIn('subscriptions.branch_id', $this->branchIds)
            ->whereNull('subscriptions.archived_at')
            ->when($from, fn (Builder $query) => $query->whereDate('subscriptions.invoice_date', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('subscriptions.invoice_date', '<=', $to))
            ->tap(fn (Builder $query) => $this->staffFilters($query, $filters))
            ->when($filters['gender'] ?? null, fn (Builder $query, string $gender) => $query->where('enquiries.gender', $gender))
            ->when($filters['plan'] ?? null, fn (Builder $query, int $plan) => $query->where('subscriptions.membership_plan_id', $plan))
            ->when($filters['batch'] ?? null, fn (Builder $query, int $batch) => $query->where('enquiries.batch_id', $batch))
            ->when(array_key_exists('cancelled', $filters) && $filters['cancelled'] !== null, fn (Builder $query) => $filters['cancelled']
                ? $query->whereNotNull('subscriptions.cancelled_at')
                : $query->whereNull('subscriptions.cancelled_at'))
            ->orderBy('subscriptions.invoice_date')
            ->toBase()
            ->get([
                'subscriptions.id', 'subscriptions.plan_name', 'subscriptions.membership_plan_id', 'subscriptions.invoice_date', 'subscriptions.start_date',
                'subscriptions.end_date', 'subscriptions.total_price', 'subscriptions.paid_amount', 'subscriptions.written_off', 'subscriptions.cancelled_at',
                'subscriptions.is_renewal', 'subscriptions.created_by as bill_rep_id', 'subscriptions.account_data',
                'enquiries.id as enquiry_id', 'enquiries.client_rep_id', 'enquiries.gender', 'enquiries.source_promotion', 'enquiries.enquiry_date',
                'enquiries.assigned_trainer_id',
            ])
            ->map(function (object $row) use ($ptPlans, $trialPlans, $basePrices): array {
                $start = Carbon::parse($row->start_date);
                $end = Carbon::parse($row->end_date);
                $data = is_string($row->account_data) ? (json_decode($row->account_data, true) ?: []) : [];

                return [
                    'id' => (int) $row->id,
                    'plan_name' => (string) $row->plan_name,
                    'plan_id' => $row->membership_plan_id === null ? null : (int) $row->membership_plan_id,
                    'invoice_date' => Carbon::parse($row->invoice_date)->toDateString(),
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'total' => round((float) $row->total_price, 2),
                    'base' => round((float) ($basePrices->get($row->membership_plan_id) ?? $row->total_price), 2),
                    'paid' => round((float) $row->paid_amount, 2),
                    'balance' => round(max(0, (float) $row->total_price - (float) $row->paid_amount - (float) $row->written_off), 2),
                    'cancelled' => $row->cancelled_at !== null,
                    'renewal' => (bool) $row->is_renewal,
                    'pt' => in_array((int) $row->membership_plan_id, $ptPlans, true),
                    'trial' => (bool) ($data['is_trial'] ?? false) || in_array((int) $row->membership_plan_id, $trialPlans, true),
                    'status' => match (true) {
                        $row->cancelled_at !== null => 'inactive',
                        $start->isAfter(today()) => 'pending',
                        $end->isBefore(today()) => 'inactive',
                        default => 'active',
                    },
                    'bill_rep_id' => $row->bill_rep_id === null ? null : (int) $row->bill_rep_id,
                    'client_rep_id' => $row->client_rep_id === null ? null : (int) $row->client_rep_id,
                    'gender' => $row->gender,
                    'source' => (string) $row->source_promotion,
                    'enquiry_id' => (int) $row->enquiry_id,
                    'trainer_id' => $row->assigned_trainer_id === null ? null : (int) $row->assigned_trainer_id,
                    'enquiry_date' => $row->enquiry_date === null ? null : Carbon::parse($row->enquiry_date)->toDateString(),
                ];
            });

        return ($filters['status'] ?? null) ? $rows->where('status', $filters['status'])->values() : $rows;
    }

    /**
     * Collections by service and new or renewal.
     *
     * @param  Collection<int, array<string, mixed>>  $receipts
     * @return array<string, array{new: float, renewal: float, total: float}>
     */
    public static function services(Collection $receipts): array
    {
        $row = fn (Collection $rows): array => [
            'new' => round($rows->where('renewal', false)->sum('amount'), 2),
            'renewal' => round($rows->where('renewal', true)->sum('amount'), 2),
            'total' => round($rows->sum('amount'), 2),
        ];

        return ['Gym' => $row($receipts->where('pt', false)), 'PT' => $row($receipts->where('pt', true)), 'Total' => $row($receipts)];
    }

    /**
     * Collections by payment mode, every mode listed.
     *
     * @param  Collection<int, array<string, mixed>>  $receipts
     * @return array<string, float>
     */
    public static function paymentModes(Collection $receipts): array
    {
        $sums = $receipts->groupBy('payment_mode')->map(fn (Collection $rows): float => round($rows->sum('amount'), 2));

        return collect(AccountOptions::PAYMENT_MODES)->mapWithKeys(fn (string $label, string $mode): array => [$label => (float) $sums->get($mode, 0)])->all();
    }

    /**
     * Amounts by the client's source of promotion, every source listed.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, float>
     */
    public static function sources(Collection $rows, string $amount = 'amount'): array
    {
        $sums = $rows->groupBy('source')->map(fn (Collection $group): float => round($group->sum($amount), 2));

        return collect(EnquiryOptions::for('source_promotion'))->mapWithKeys(fn (string $label, string $source): array => [$label => (float) $sums->get($source, 0)])->all();
    }

    /**
     * Subscriptions per plan, grouped into gym, personal training and free trial memberships.
     *
     * @param  Collection<int, array<string, mixed>>  $subscriptions
     * @return array<string, array{summary: array<string, float|int>, plans: array<string, array<string, float|int>>}>
     */
    public static function plans(Collection $subscriptions): array
    {
        $figures = fn (Collection $rows): array => [
            'subscriptions' => $rows->count(),
            'active' => $rows->where('status', 'active')->count(),
            'pending' => $rows->where('status', 'pending')->count(),
            'inactive' => $rows->where('status', 'inactive')->count(),
            'new' => $rows->where('renewal', false)->count(),
            'renewal' => $rows->where('renewal', true)->count(),
            'billing' => round($rows->sum('total'), 2),
            'received' => round($rows->sum('paid'), 2),
            'balance' => round($rows->where('cancelled', false)->sum('balance'), 2),
        ];
        $group = fn (Collection $rows): array => [
            'summary' => $figures($rows),
            'plans' => $rows->groupBy('plan_name')->map($figures)->sortByDesc('subscriptions')->all(),
        ];

        return [
            'Free Trial' => $group($subscriptions->where('trial', true)),
            'Gym Membership' => $group($subscriptions->where('trial', false)->where('pt', false)),
            'PT Membership' => $group($subscriptions->where('trial', false)->where('pt', true)),
            'Total' => ['summary' => $figures($subscriptions), 'plans' => []],
        ];
    }

    /**
     * Amounts per staff member, split into PT and gym, new and renewal.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, array{pt_renewal: float, pt_new: float, gym_renewal: float, gym_new: float, total: float}>
     */
    public static function byStaff(Collection $rows, string $staffKey, string $amount, Collection $names): array
    {
        return $rows->groupBy(fn (array $row): string => (string) ($row[$staffKey] ?? ''))
            ->mapWithKeys(fn (Collection $group, string $staffId): array => [
                ($staffId === '' ? 'Not Assigned' : ($names->get((int) $staffId) ?? 'Former staff')) => [
                    'pt_renewal' => round($group->where('pt', true)->where('renewal', true)->sum($amount), 2),
                    'pt_new' => round($group->where('pt', true)->where('renewal', false)->sum($amount), 2),
                    'gym_renewal' => round($group->where('pt', false)->where('renewal', true)->sum($amount), 2),
                    'gym_new' => round($group->where('pt', false)->where('renewal', false)->sum($amount), 2),
                    'total' => round($group->sum($amount), 2),
                ],
            ])
            ->sortKeys()
            ->all();
    }

    /**
     * Each staff target of a month against what its staff member sold, as bill rep, that month.
     *
     * @param  Collection<int, array<string, mixed>>  $subscriptions  Subscriptions invoiced that month.
     * @param  Collection<int, string>  $names
     * @return list<array{user_id: int, name: string, type: string, target: float, achieved: float, percent: float, commission: float}>
     */
    public function targets(int $year, int $month, Collection $subscriptions, Collection $names): array
    {
        $paid = $subscriptions->where('cancelled', false)->where('trial', false);

        return StaffTarget::query()->whereIn('branch_id', $this->branchIds)->where('year', $year)->where('month', $month)->get()
            ->map(function (StaffTarget $target) use ($paid, $names): array {
                $sold = $paid->where('bill_rep_id', $target->user_id);
                $achieved = round(match ($target->target_type) {
                    'PT' => $sold->where('pt', true)->sum('total'),
                    'GT' => $sold->where('pt', false)->sum('total'),
                    'NEWPT' => $sold->where('pt', true)->where('renewal', false)->sum('total'),
                    'NEWGT' => $sold->where('pt', false)->where('renewal', false)->sum('total'),
                    'RENPT' => $sold->where('pt', true)->where('renewal', true)->sum('total'),
                    'RENGT' => $sold->where('pt', false)->where('renewal', true)->sum('total'),
                    default => $sold->sum('total'),
                }, 2);
                $levels = collect($target->levels ?? [])->filter(fn (array $level): bool => (float) ($level['target'] ?? 0) > 0)->sortBy(fn (array $level): float => (float) $level['target']);
                $reached = $levels->filter(fn (array $level): bool => $achieved >= (float) $level['target'])->last();
                $goal = (float) ($levels->last()['target'] ?? 0);
                $commission = (float) ($reached['commission'] ?? 0);

                return [
                    'user_id' => (int) $target->user_id,
                    'name' => $names->get($target->user_id) ?? 'Former staff',
                    'type' => StaffOptions::TARGET_TYPES[$target->target_type] ?? $target->target_type,
                    'target' => round($goal, 2),
                    'achieved' => $achieved,
                    'percent' => $goal > 0 ? round($achieved / $goal * 100, 1) : 0.0,
                    'commission' => round($target->commission_type === 'PC' ? $achieved * $commission / 100 : $commission, 2),
                ];
            })->sortBy('name')->values()->all();
    }

    /**
     * Subscriptions sold in each month of a year.
     *
     * @return array<int, array{count: int, amount: float, gym_count: int, gym_amount: float, pt_count: int, pt_amount: float}>
     */
    public function monthlyBilling(int $year): array
    {
        $rows = $this->subscriptions(Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear(), ['cancelled' => false])
            ->groupBy(fn (array $row): int => (int) substr($row['invoice_date'], 5, 2));

        return collect(range(1, 12))->mapWithKeys(function (int $month) use ($rows): array {
            $group = $rows->get($month, collect());

            return [$month => [
                'count' => $group->count(),
                'amount' => round($group->sum('total'), 2),
                'gym_count' => $group->where('pt', false)->count(),
                'gym_amount' => round($group->where('pt', false)->sum('total'), 2),
                'pt_count' => $group->where('pt', true)->count(),
                'pt_amount' => round($group->where('pt', true)->sum('total'), 2),
            ]];
        })->all();
    }

    /**
     * Collections in each month of a year, new and renewal.
     *
     * @return array<int, array{new: float, renewal: float, total: float}>
     */
    public function monthlyCollection(int $year): array
    {
        $rows = $this->receipts(Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear())
            ->groupBy(fn (array $row): int => (int) substr($row['paid_on'], 5, 2));

        return collect(range(1, 12))->mapWithKeys(function (int $month) use ($rows): array {
            $group = $rows->get($month, collect());

            return [$month => [
                'new' => round($group->where('renewal', false)->sum('amount'), 2),
                'renewal' => round($group->where('renewal', true)->sum('amount'), 2),
                'total' => round($group->sum('amount'), 2),
            ]];
        })->all();
    }

    /**
     * Expenses with whether they are salary and whose salary it was.
     *
     * @return Collection<int, array{amount: float, date: string, salary: bool, vendor: ?string, role: ?string, trainer: bool}>
     */
    public function expenses(?Carbon $from, ?Carbon $to): Collection
    {
        $expenses = AccountExpense::query()
            ->whereIn('account_expenses.branch_id', $this->branchIds)
            ->when($from, fn (Builder $query) => $query->whereDate('account_expenses.expense_date', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('account_expenses.expense_date', '<=', $to))
            ->leftJoin('account_vendors', 'account_vendors.id', '=', 'account_expenses.vendor_id')
            ->toBase()
            ->get(['account_expenses.id', 'account_expenses.total', 'account_expenses.expense_date', 'account_expenses.category', 'account_vendors.name as vendor']);

        $payees = AccountPayroll::query()->whereIn('expense_id', $expenses->pluck('id'))->with(['user.trainerProfile', 'user.staffProfile'])->get()->keyBy('expense_id');

        return $expenses->map(function (object $expense) use ($payees): array {
            $payee = $payees->get($expense->id)?->user;
            $trainer = $payee?->trainerProfile !== null;

            return [
                'amount' => round((float) $expense->total, 2),
                'date' => Carbon::parse($expense->expense_date)->toDateString(),
                'salary' => $payee !== null || $expense->category === '1',
                'vendor' => $expense->vendor,
                'role' => $trainer ? $payee->trainerProfile->employee_type : $payee?->staffProfile?->employee_type,
                'trainer' => $trainer,
            ];
        });
    }

    /**
     * Expenses in each month of a year, salary and vendor.
     *
     * @return array<int, array{salary: float, vendor: float, total: float, count: int, parts: array{float, float, float}}>
     */
    public function monthlyExpenses(int $year): array
    {
        $rows = $this->expenses(Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear())
            ->groupBy(fn (array $row): int => (int) substr($row['date'], 5, 2));

        return collect(range(1, 12))->mapWithKeys(function (int $month) use ($rows): array {
            $group = $rows->get($month, collect());
            $day = fn (array $row): int => (int) substr($row['date'], 8, 2);

            return [$month => [
                'salary' => round($group->where('salary', true)->sum('amount'), 2),
                'vendor' => round($group->where('salary', false)->sum('amount'), 2),
                'total' => round($group->sum('amount'), 2),
                'count' => $group->count(),
                'parts' => [
                    round($group->filter(fn (array $row): bool => $day($row) <= 10)->sum('amount'), 2),
                    round($group->filter(fn (array $row): bool => $day($row) > 10 && $day($row) <= 20)->sum('amount'), 2),
                    round($group->filter(fn (array $row): bool => $day($row) > 20)->sum('amount'), 2),
                ],
            ]];
        })->all();
    }

    /**
     * Expense splits for one date range.
     *
     * @return array{totals: array<string, float>, salary: array<string, float>, staff: array<string, float>, trainers: array<string, float>, vendors: array<string, float>}
     */
    public function expenseBreakdown(?Carbon $from, ?Carbon $to): array
    {
        $rows = $this->expenses($from, $to);
        $salaries = $rows->where('salary', true);
        $byRole = fn (Collection $rows, array $roles): array => collect($roles)
            ->mapWithKeys(fn (string $label, string $role): array => [$label => round($rows->where('role', $role)->sum('amount'), 2)])->all();

        return [
            'totals' => [
                'Salary Expenses' => round($salaries->sum('amount'), 2),
                'Vendor Expenses' => round($rows->where('salary', false)->sum('amount'), 2),
                'Total Expenses' => round($rows->sum('amount'), 2),
            ],
            'salary' => [
                'Trainer' => round($salaries->where('trainer', true)->sum('amount'), 2),
                'Staff' => round($salaries->where('trainer', false)->sum('amount'), 2),
                'Total Salary Expenses' => round($salaries->sum('amount'), 2),
            ],
            'staff' => $byRole($salaries->where('trainer', false), StaffOptions::EMPLOYEE_TYPES),
            'trainers' => $byRole($salaries->where('trainer', true), TrainerOptions::for('employee_type')),
            'vendors' => $rows->where('salary', false)->groupBy(fn (array $row): string => $row['vendor'] ?? 'Non Register Vendor')
                ->map(fn (Collection $group): float => round($group->sum('amount'), 2))->sortKeys()->all(),
        ];
    }

    /**
     * Expected money for this month and the months after it: memberships ending that month (renewals at
     * the same price) and balances falling due that month. Overdue balances count in this month.
     *
     * @param  array<string, string>  $categories  Service key => label, for the category breakdown.
     * @return array{balance: float, months: array<string, array{renewal: float, renewal_count: int, balance: float, balance_count: int, expected: float, categories: array<string, array{float, int}>}>}
     */
    public function forecast(int $months, ?string $category, ?string $clientRep, array $categories): array
    {
        $start = today()->startOfMonth();
        $end = $start->copy()->addMonthsNoOverflow($months)->endOfMonth();
        $planCategories = MembershipPlan::query()->where('gym_id', $this->gymId)->pluck('categories', 'id')
            ->map(fn (mixed $value): array => is_array($value) ? $value : (json_decode((string) $value, true) ?: []));
        $rows = Subscription::query()
            ->join('enquiries', 'enquiries.id', '=', 'subscriptions.enquiry_id')
            ->whereIn('subscriptions.branch_id', $this->branchIds)
            ->whereNull('subscriptions.archived_at')->whereNull('subscriptions.cancelled_at')
            ->tap(fn (Builder $query) => $this->staffFilters($query, ['client_rep' => $clientRep]))
            ->toBase()
            ->get(['subscriptions.membership_plan_id', 'subscriptions.end_date', 'subscriptions.renewed_at', 'subscriptions.total_price', 'subscriptions.paid_amount', 'subscriptions.written_off', 'subscriptions.account_data'])
            ->map(function (object $row) use ($planCategories, $start): array {
                $data = is_string($row->account_data) ? (json_decode($row->account_data, true) ?: []) : [];
                $due = isset($data['balance_due_date']) ? Carbon::parse($data['balance_due_date']) : $start;

                return [
                    'categories' => $planCategories->get($row->membership_plan_id, []),
                    'renews_in' => $row->renewed_at === null ? Carbon::parse($row->end_date)->format('Y-m') : null,
                    'total' => (float) $row->total_price,
                    'balance' => max(0, (float) $row->total_price - (float) $row->paid_amount - (float) $row->written_off),
                    'due_in' => ($due->lt($start) ? $start : $due)->format('Y-m'),
                ];
            })
            ->when($category, fn (Collection $rows, string $category) => $rows->filter(fn (array $row): bool => in_array($category, $row['categories'], true)));

        $owing = $rows->where('balance', '>', 0);

        return [
            'balance' => round($owing->sum('balance'), 2),
            'months' => collect(range(0, $months))->mapWithKeys(function (int $offset) use ($start, $rows, $owing, $categories): array {
                $month = $start->copy()->addMonthsNoOverflow($offset);
                $renewing = $rows->where('renews_in', $month->format('Y-m'));
                $due = $owing->where('due_in', $month->format('Y-m'));

                return [$month->format('M Y') => [
                    'renewal' => round($renewing->sum('total'), 2),
                    'renewal_count' => $renewing->count(),
                    'balance' => round($due->sum('balance'), 2),
                    'balance_count' => $due->count(),
                    'expected' => round($renewing->sum('total') + $due->sum('balance'), 2),
                    'categories' => collect($categories)->mapWithKeys(function (string $label, string $key) use ($renewing): array {
                        $mine = $renewing->filter(fn (array $row): bool => in_array($key, $row['categories'], true));

                        return [$label => [round($mine->sum('total'), 2), $mine->count()]];
                    })->all(),
                ]];
            })->all(),
        ];
    }

    /**
     * Names of the gym's people by id, for staff columns.
     *
     * @return Collection<int, string>
     */
    public function staffNames(): Collection
    {
        return User::query()->where(fn (Builder $query) => $query->where('gym_id', $this->gymId)->orWhereHas('gym', fn (Builder $gym) => $gym->whereKey($this->gymId)))
            ->pluck('name', 'id');
    }

    /**
     * Plans whose sessions are personal training.
     *
     * @return list<int>
     */
    public function ptPlanIds(): array
    {
        return $this->ptPlanIds ??= MembershipPlan::query()->where('gym_id', $this->gymId)->get(['id', 'categories'])
            ->filter(fn (MembershipPlan $plan): bool => in_array(MembershipPlanOptions::PersonalTrainingCategory, $plan->categories ?? [], true))
            ->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();
    }

    /**
     * Plans that are free trials.
     *
     * @return list<int>
     */
    public function trialPlanIds(): array
    {
        return $this->trialPlanIds ??= MembershipPlan::query()->where('gym_id', $this->gymId)->where('is_free_trial', true)
            ->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  array<string, mixed>  $filters
     */
    private function staffFilters(Builder $query, array $filters): void
    {
        $clientRep = $filters['client_rep'] ?? null;

        if ($clientRep === 'none') {
            $query->whereNull('enquiries.client_rep_id');
        } elseif ($clientRep !== null && $clientRep !== '') {
            $query->where('enquiries.client_rep_id', (int) $clientRep);
        }

        if (! empty($filters['bill_rep'])) {
            $query->where('subscriptions.created_by', (int) $filters['bill_rep']);
        }
    }
}
