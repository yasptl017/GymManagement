<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\MembershipPlan;
use App\Models\User;
use App\Support\AccountOptions;
use App\Support\AnalysisOptions;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\EnquiryOptions;
use App\Support\MembershipPlanOptions;
use App\Support\MoneyAnalysis;
use App\Support\SalesAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Collection, Subscriptions, Expense, Profit & Loss, Billing and Daily Collection analysis pages.
 */
class MoneyAnalysisController extends Controller
{
    /**
     * Collections by service, payment mode and source, "This v/s That".
     */
    public function collection(Request $request, BranchContext $branchContext): View
    {
        $money = $this->money($branchContext);
        $input = $request->validate(AnalysisOptions::sideRules(withRep: true));
        $sides = collect(AnalysisOptions::sides($input, 3))->map(function (array $side) use ($money): array {
            $receipts = $money->receipts($side['from'], $side['to'], ['client_rep' => $side['rep']]);

            return [...$side, 'services' => MoneyAnalysis::services($receipts), 'modes' => MoneyAnalysis::paymentModes($receipts), 'sources' => MoneyAnalysis::sources($receipts)];
        })->all();

        return view('gym.analysis.collection', [
            'sides' => $sides,
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Subscriptions sold by month and how each plan is doing.
     */
    public function subscriptions(Request $request, BranchContext $branchContext): View
    {
        $money = $this->money($branchContext);
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'client_rep' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', Rule::in(EnquiryOptions::keys('gender'))],
        ]);
        $year = AnalysisOptions::year($request);
        $rows = $money->subscriptions(
            isset($filters['from']) ? Carbon::parse($filters['from']) : null,
            isset($filters['to']) ? Carbon::parse($filters['to']) : null,
            ['client_rep' => $filters['client_rep'] ?? null, 'gender' => $filters['gender'] ?? null],
        );

        return view('gym.analysis.subscriptions', [
            'year' => $year,
            'monthly' => $money->monthlyBilling($year),
            'plans' => MoneyAnalysis::plans($rows),
            'filters' => $filters,
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Expenses by month, their averages, and salary against vendor spending "This v/s That".
     */
    public function expenses(Request $request, BranchContext $branchContext): View
    {
        $money = $this->money($branchContext);
        $input = $request->validate(AnalysisOptions::sideRules());
        $year = AnalysisOptions::year($request);
        $monthly = $money->monthlyExpenses($year);
        $months = $year === now()->year ? now()->month : 12;
        $total = array_sum(array_column($monthly, 'total'));

        return view('gym.analysis.expenses', [
            'year' => $year,
            'monthly' => $monthly,
            'averages' => [
                'Yearly Average (per month)' => round($total / $months, 2),
                ...collect([1, 2, 3, 4])->mapWithKeys(fn (int $quarter): array => [
                    "Q{$quarter} Monthly Average" => round(collect($monthly)->only(range($quarter * 3 - 2, $quarter * 3))->sum('total') / 3, 2),
                ])->all(),
            ],
            'sides' => collect(AnalysisOptions::sides($input, 1))->map(fn (array $side): array => [...$side, ...$money->expenseBreakdown($side['from'], $side['to'])])->all(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Collections against expenses, month by month.
     */
    public function profitLoss(Request $request, BranchContext $branchContext): View
    {
        $money = $this->money($branchContext);
        $year = AnalysisOptions::year($request);
        $collection = $money->monthlyCollection($year);
        $expenses = $money->monthlyExpenses($year);
        $collected = array_sum(array_column($collection, 'total'));
        $spent = array_sum(array_column($expenses, 'total'));

        return view('gym.analysis.profit-loss', [
            'year' => $year,
            'collection' => $collection,
            'expenses' => $expenses,
            'totals' => ['collection' => round($collected, 2), 'expense' => round($spent, 2), 'profit' => round($collected - $spent, 2)],
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Bills of a date range: totals, services, sources, payment modes, plans and each staff member's bills.
     */
    public function billing(Request $request, BranchContext $branchContext): View
    {
        return view('gym.analysis.billing', $this->billingData($request, $branchContext));
    }

    /**
     * Bills of a date range by bill rep and client rep, with each bill rep's highest target for the month.
     */
    public function salesLeaderboard(Request $request, BranchContext $branchContext): View
    {
        $data = $this->billingData($request, $branchContext);
        $targets = collect($data['targets'])->groupBy('user_id')->map(fn (Collection $rows): float => (float) $rows->max('target'));
        $names = $this->money($branchContext)->staffNames();
        $leaders = $data['receipts']->groupBy(fn (array $row): string => (string) ($row['bill_rep_id'] ?? ''))
            ->mapWithKeys(function (Collection $rows, string $userId) use ($targets, $names): array {
                $collected = round($rows->sum('amount'), 2);
                $target = $userId === '' ? 0.0 : (float) $targets->get((int) $userId, 0);
                $split = MoneyAnalysis::byStaff($rows, 'bill_rep_id', 'amount', $names);

                return [($userId === '' ? 'Not Assigned' : ($names->get((int) $userId) ?? 'Former staff')) => [
                    ...collect(reset($split))->except('total')->all(),
                    'target' => $target,
                    'collected' => $collected,
                    'percent' => $target > 0 ? round($collected / $target * 100, 1).'%' : 'NA',
                ]];
            })->sortByDesc('collected')->all();

        return view('gym.analysis.sales-leaderboard', [...$data, 'leaders' => $leaders]);
    }

    /**
     * Each trainer's (or staff member's) collections in a month as bill rep, with their targets.
     */
    public function leaderboard(Request $request, BranchContext $branchContext): View
    {
        $money = $this->money($branchContext);
        $filters = $request->validate([
            'type' => ['nullable', Rule::in(['trainer', 'staff'])],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $type = $filters['type'] ?? 'trainer';
        $year = AnalysisOptions::year($request);
        $month = (int) ($filters['month'] ?? now()->month);
        $from = Carbon::create($year, $month)->startOfMonth();
        $to = $from->copy()->endOfMonth();
        $people = ($type === 'trainer' ? $branchContext->trainers() : $branchContext->employees()->reject(fn (User $user): bool => $user->hasRole(UserRole::Trainer)))
            ->pluck('name', 'id');
        $receipts = $money->receipts($from, $to)->filter(fn (array $row): bool => $people->has($row['bill_rep_id']));
        $names = $money->staffNames();

        return view('gym.analysis.leaderboard', [
            'type' => $type,
            'year' => $year,
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'leaders' => collect(MoneyAnalysis::byStaff($receipts, 'bill_rep_id', 'amount', $names))->sortByDesc('total')->all(),
            'billRepIds' => $receipts->pluck('bill_rep_id', 'bill_rep_id')->mapWithKeys(fn (int $id): array => [$names->get($id) ?? 'Former staff' => $id])->all(),
            'targets' => collect($money->targets($year, $month, $money->subscriptions($from, $to), $names))->filter(fn (array $row): bool => $people->has($row['user_id']))->values()->all(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Money expected this month and the next twelve: renewals and balances falling due.
     */
    public function revenueForecast(Request $request, BranchContext $branchContext): View
    {
        $money = $this->money($branchContext);
        $categories = MembershipPlanOptions::categories();
        $filters = $request->validate([
            'category' => ['nullable', Rule::in(array_keys($categories))],
            'client_rep' => ['nullable', Rule::in(['none', ...$branchContext->employees()->pluck('id')->map(fn (int $id): string => (string) $id)->all()])],
        ]);

        return view('gym.analysis.revenue-forecast', [
            'forecast' => $money->forecast(12, $filters['category'] ?? null, $filters['client_rep'] ?? null, $categories),
            'categories' => $categories,
            'filters' => $filters,
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function billingData(Request $request, BranchContext $branchContext): array
    {
        $gym = $branchContext->gymOrFail();
        $money = $this->money($branchContext);
        $plans = $branchContext->availableIn(MembershipPlan::query()->where('gym_id', $gym->id))->orderBy('name')->pluck('name', 'id');
        $batches = Batch::query()->whereIn('branch_id', $branchContext->branches()->pluck('id'))->orderBy('name')->pluck('name', 'id');
        $employeeIds = $branchContext->employees()->pluck('id')->map(fn (int $id): string => (string) $id)->all();
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'plan' => ['nullable', Rule::in($plans->keys()->map(fn (int $id): string => (string) $id)->all())],
            'service' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'created_by' => ['nullable', Rule::in($employeeIds)],
            'payment_mode' => ['nullable', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))],
            'bill_status' => ['nullable', Rule::in(['paid', 'cancel'])],
            'client_rep' => ['nullable', Rule::in(['none', ...$employeeIds])],
            'bill_rep' => ['nullable', Rule::in($employeeIds)],
            'gender' => ['nullable', Rule::in(EnquiryOptions::keys('gender'))],
            'status' => ['nullable', Rule::in(['active', 'pending', 'inactive'])],
            'batch' => ['nullable', Rule::in($batches->keys()->map(fn (int $id): string => (string) $id)->all())],
        ]);
        $from = Carbon::parse($filters['from'] ?? today()->startOfMonth());
        $to = Carbon::parse($filters['to'] ?? today());
        $names = $money->staffNames();

        $subscriptions = $money->subscriptions($from, $to, [
            'client_rep' => $filters['client_rep'] ?? null,
            'bill_rep' => $filters['bill_rep'] ?? null,
            'gender' => $filters['gender'] ?? null,
            'plan' => isset($filters['plan']) ? (int) $filters['plan'] : null,
            'batch' => isset($filters['batch']) ? (int) $filters['batch'] : null,
            'status' => $filters['status'] ?? null,
            'cancelled' => match ($filters['bill_status'] ?? null) {
                'paid' => false,
                'cancel' => true,
                default => null,
            },
        ]);

        if (isset($filters['service'])) {
            $servicePlans = MembershipPlan::query()->where('gym_id', $gym->id)->whereJsonContains('categories', $filters['service'])->pluck('id')->all();
            $subscriptions = $subscriptions->filter(fn (array $row): bool => in_array($row['plan_id'], $servicePlans, true))->values();
        }

        $ids = $subscriptions->pluck('id')->all();
        $receipts = $money->receipts($from, $to)
            ->filter(fn (array $row): bool => in_array($row['subscription_id'], $ids, true))
            ->when($filters['payment_mode'] ?? null, fn (Collection $rows, string $mode) => $rows->where('payment_mode', $mode))
            ->when($filters['created_by'] ?? null, fn (Collection $rows, string $user) => $rows->where('recorded_by', (int) $user))
            ->values();
        $billed = $subscriptions->where('cancelled', false);

        return [
            'receipts' => $receipts,
            'totals' => [
                'Total Bill' => round($billed->sum('total'), 2),
                'Total Paid' => round($receipts->sum('amount'), 2),
                'Total Cancel' => round($subscriptions->where('cancelled', true)->sum('total'), 2),
                'Total Balance' => round($billed->sum('balance'), 2),
            ],
            'services' => MoneyAnalysis::services($receipts),
            'sources' => MoneyAnalysis::sources($billed, 'total'),
            'modes' => MoneyAnalysis::paymentModes($receipts),
            'plans' => MoneyAnalysis::plans($subscriptions),
            'billReps' => MoneyAnalysis::byStaff($billed, 'bill_rep_id', 'total', $names),
            'clientReps' => MoneyAnalysis::byStaff($billed, 'client_rep_id', 'total', $names),
            'createdBy' => MoneyAnalysis::byStaff($receipts, 'recorded_by', 'amount', $names),
            'targets' => $money->targets($from->year, $from->month, $money->subscriptions($from->copy()->startOfMonth(), $from->copy()->endOfMonth()), $names),
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
            'plansList' => $plans,
            'batches' => $batches,
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
        ];
    }

    /**
     * One month day by day: enquiries, billing, collections and conversions.
     */
    public function dailyCollection(Request $request, BranchContext $branchContext): View|StreamedResponse
    {
        $money = $this->money($branchContext);
        $employeeIds = $branchContext->employees()->pluck('id')->map(fn (int $id): string => (string) $id)->all();
        $filters = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'client_rep' => ['nullable', Rule::in(['none', ...$employeeIds])],
            'bill_rep' => ['nullable', Rule::in($employeeIds)],
            'export' => ['nullable', 'boolean'],
            'print' => ['nullable', 'boolean'],
        ]);
        $year = AnalysisOptions::year($request);
        $month = (int) ($filters['month'] ?? now()->month);
        $from = Carbon::create($year, $month)->startOfMonth();
        $to = $from->copy()->endOfMonth();
        $staff = ['client_rep' => $filters['client_rep'] ?? null, 'bill_rep' => $filters['bill_rep'] ?? null];

        $receipts = $money->receipts($from, $to, $staff);
        $subscriptions = $money->subscriptions($from, $to, [...$staff, 'cancelled' => false])->where('trial', false);
        $sales = new SalesAnalysis($this->branchIds($branchContext), $money);
        $enquiries = $sales->enquiries($from, $to)
            ->when($staff['client_rep'], fn (Collection $rows, string $rep) => $rows->filter(fn (object $row): bool => $rep === 'none' ? $row->client_rep_id === null : (int) $row->client_rep_id === (int) $rep));
        $conversions = $sales->conversions()->only($subscriptions->pluck('enquiry_id')->all())
            ->filter(fn (array $row): bool => in_array($row['id'], $subscriptions->pluck('id')->all(), true));
        $amounts = fn (Collection $rows, bool $renewal, bool $pt): array => [
            round($rows->where('renewal', $renewal)->where('pt', $pt)->sum('amount'), 2),
            $rows->where('renewal', $renewal)->where('pt', $pt)->unique('subscription_id')->count(),
        ];

        $days = collect(range(1, $from->daysInMonth))->mapWithKeys(function (int $day) use ($from, $receipts, $subscriptions, $enquiries, $conversions, $amounts): array {
            $date = $from->copy()->day($day)->toDateString();
            $paid = $receipts->where('paid_on', $date);
            $spot = $conversions->filter(fn (array $row): bool => $row['invoice_date'] === $date && $row['enquiry_date'] === $date);

            return [$date => [
                'enquiries' => $enquiries->where('enquiry_date', $date)->count(),
                'billing' => round($subscriptions->where('invoice_date', $date)->sum('total'), 2),
                'received' => round($paid->sum('amount'), 2),
                'spot' => round($spot->sum('total'), 2),
                'spot_count' => $spot->count(),
                'converted' => $conversions->where('invoice_date', $date)->count(),
                'new_gym' => $amounts($paid, false, false),
                'new_pt' => $amounts($paid, false, true),
                'renewal_gym' => $amounts($paid, true, false),
                'renewal_pt' => $amounts($paid, true, true),
            ]];
        });

        $columns = ['Date', 'New Enquiries', 'Billing', 'Amount Received', 'Spot Conversion Amount', 'Spot Conversions', 'Total Converted', 'New Gym Amount', 'New PT Amount', 'Renewal Gym Amount', 'Renewal PT Amount'];
        $cells = fn (string $date, array $row): array => [
            $date, $row['enquiries'], $row['billing'], $row['received'], $row['spot'], $row['spot_count'], $row['converted'],
            $row['new_gym'][0], $row['new_pt'][0], $row['renewal_gym'][0], $row['renewal_pt'][0],
        ];

        if ($request->boolean('export')) {
            return response()->streamDownload(function () use ($days, $columns, $cells): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, $columns);
                foreach ($days as $date => $row) {
                    fputcsv($output, array_map(fn (mixed $value): string => Csv::safeCell($value), $cells($date, $row)));
                }
                fclose($output);
            }, 'daily-collection-'.$from->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        if ($request->boolean('print')) {
            return view('gym.accounts.print-register', [
                'title' => 'Daily Collection Analysis',
                'subtitle' => $from->format('F Y'),
                'columns' => $columns,
                'rows' => $days->map(fn (array $row, string $date): array => ['cells' => array_combine($columns, array_map('strval', $cells($date, $row)))])->values(),
            ]);
        }

        return view('gym.analysis.daily-collection', [
            'year' => $year,
            'month' => $month,
            'from' => $from,
            'days' => $days,
            'totals' => [
                'Amount Received' => round($receipts->sum('amount'), 2),
                'Billing' => round($subscriptions->sum('total'), 2),
                'Balance' => round($subscriptions->sum('balance'), 2),
            ],
            'summary' => [
                'enquiries' => $enquiries->count(),
                'open' => $enquiries->where('status', 'open')->count(),
                'converted_gym' => $conversions->where('pt', false)->count(),
                'converted_pt' => $conversions->where('pt', true)->count(),
                'new_gym' => $amounts($receipts, false, false),
                'new_pt' => $amounts($receipts, false, true),
                'renewal_gym' => $amounts($receipts, true, false),
                'renewal_pt' => $amounts($receipts, true, true),
            ],
            'filters' => $filters,
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    private function money(BranchContext $branchContext): MoneyAnalysis
    {
        return new MoneyAnalysis($this->branchIds($branchContext), $branchContext->gymOrFail()->id);
    }

    /**
     * @return list<int>
     */
    private function branchIds(BranchContext $branchContext): array
    {
        $branchContext->gymOrFail();

        return $branchContext->inScope()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
    }
}
