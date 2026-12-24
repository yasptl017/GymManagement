<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\AccountFilterRequest;
use App\Http\Requests\Gym\AccountTransactionRequest;
use App\Models\AccountEvent;
use App\Models\AccountReceipt;
use App\Models\AccountSession;
use App\Models\Subscription;
use App\Support\AccountOptions;
use App\Support\AccountRegisters;
use App\Support\AccountTransactions;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\MembershipPlanOptions;
use App\Support\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountRegisterController extends Controller
{
    public function index(AccountFilterRequest $request, string $register, BranchContext $context): View|StreamedResponse
    {
        abort_unless(isset(AccountOptions::REGISTERS[$register]), 404);
        if ($register === 'collection-report') {
            if ($request->filled('report')) {
                $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.Carbon::parse($request->input('from'))->addMonthsNoOverflow(3)->toDateString()]]);
            }

            return view('gym.accounts.collection', ['branches' => $context->branches(), 'selectedBranch' => $context->selected()]);
        }
        $report = new AccountRegisters($request->validated(), $context);
        $query = $report->query($register);
        $definition = AccountOptions::REGISTERS[$register];
        $columns = array_values(array_filter($definition['columns'], fn (string $c): bool => ! in_array($c, ['Action', 'Action !'], true)));
        if ($request->input('export') === 'print') {
            return view('gym.accounts.print-register', ['title' => $definition['title'], 'columns' => $columns, 'rows' => $query->get()->map(fn ($item) => $report->row($item))]);
        }
        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($query, $report, $columns): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, $columns, escape: '');
                foreach ($query->lazy(200) as $item) {
                    $row = $report->row($item)['cells'];
                    fputcsv($out, array_map(fn (string $c): string => Csv::safeCell($row[$c] ?? ''), $columns), escape: '');
                }
                fclose($out);
            }, $register.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        $items = $query->paginate(25)->withQueryString();
        $rows = $items->getCollection()->map(fn ($item) => $report->row($item));

        return view('gym.accounts.register', [
            'register' => $register, 'definition' => $definition, 'columns' => $columns, 'items' => $items, 'rows' => $rows,
            'selectedBranch' => $context->selected(), 'options' => $this->filterOptions($context),
            'balanceDue' => ($definition['balance'] ?? false) ? $report->balanceDue() : null,
        ]);
    }

    /**
     * The people, plans, services and coupons the register filters offer.
     *
     * @return array{people: array<int, string>, trainers: array<int, string>, plans: array<int, string>, services: array<string, string>, coupons: array<int, string>}
     */
    private function filterOptions(BranchContext $context): array
    {
        $gym = $context->gymOrFail();
        $people = $gym->staff()->orderBy('name')->pluck('name', 'id');
        if ($gym->owner) {
            $people->prepend($gym->owner->name, $gym->owner->id);
        }

        return [
            'people' => $people->all(),
            'trainers' => $gym->staff()->whereHas('trainerProfile', fn ($q) => $q->whereIn('branch_id', $context->branches()->pluck('id')))->orderBy('name')->pluck('name', 'id')->all(),
            'plans' => $gym->membershipPlans()->orderBy('name')->pluck('name', 'id')->all(),
            'services' => MembershipPlanOptions::categories(),
            'coupons' => $gym->coupons()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    /**
     * A printable receipt, as Print Receipt opens on the reference panel.
     */
    public function receipt(AccountReceipt $receipt, BranchContext $context): View
    {
        $subscription = (new AccountRegisters([], $context))->subscriptions()->with(['member', 'branch'])->findOrFail($receipt->subscription_id);
        abort_unless($receipt->branch_id === $subscription->branch_id, 404);

        return view('gym.accounts.receipt', ['receipt' => $receipt->load('creator'), 'subscription' => $subscription]);
    }

    /**
     * A printable invoice, as See Invoice opens on the reference panel.
     */
    public function invoice(Subscription $subscription, BranchContext $context): View
    {
        $subscription = (new AccountRegisters([], $context))->subscriptions()->with(['member', 'branch', 'creator'])->findOrFail($subscription->id);

        return view('gym.accounts.invoice', ['subscription' => $subscription, 'receipts' => AccountReceipt::query()->where('subscription_id', $subscription->id)->whereNull('voided_at')->orderBy('paid_on')->get()]);
    }

    public function show(Subscription $subscription, BranchContext $context): View
    {
        $s = (new AccountRegisters([], $context))->subscriptions()->with(['member', 'branch', 'membershipPlan'])->findOrFail($subscription->id);

        return view('gym.accounts.subscription', ['subscription' => $s, 'members' => (new AccountRegisters([], $context))->members()->where('branch_id', $s->branch_id)->orderBy('customer_first_name')->get(), 'plans' => $context->gymOrFail()->membershipPlans()->active()->orderBy('name')->get(), 'trainers' => $context->gymOrFail()->staff()->whereHas('trainerProfile', fn ($q) => $q->where('branch_id', $s->branch_id))->get(), 'sessions' => $s->accountSessions()->whereNull('deleted_at')->with('trainer')->orderByDesc('recorded_at')->get(), 'receipts' => AccountReceipt::query()->where('subscription_id', $s->id)->orderByDesc('paid_on')->get()]);
    }

    public function transaction(AccountTransactionRequest $request, Subscription $subscription, BranchContext $context, AccountTransactions $transactions): RedirectResponse
    {
        $permission = AccountOptions::operationPermission($request->validated('operation'));
        abort_if(app(StaffAccess::class)->isStaff() && ! app(StaffAccess::class)->has($permission), 403);
        $transactions->apply($subscription, $request->validated(), $context);

        return back()->with('status', 'Account updated.');
    }

    public function details(Request $request, Subscription $subscription, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['tax_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'], 'balance_due_date' => ['nullable', 'date_format:Y-m-d'], 'sessions' => ['nullable', 'integer', 'between:0,9999'], 'is_trial' => ['sometimes', 'boolean'], 'is_course' => ['sometimes', 'boolean'], 'is_recurring' => ['sometimes', 'boolean'], 'next_payable_amount' => ['required_if:is_recurring,1', 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'], 'next_payable_date' => ['required_if:is_recurring,1', 'nullable', 'date_format:Y-m-d']]);
        DB::transaction(function () use ($data, $request, $subscription, $context): void {
            $s = (new AccountRegisters([], $context))->subscriptions()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            abort_if($s->archived_at || $s->cancelled_at, 422, 'Closed subscriptions cannot be edited.');
            if (isset($data['tax_amount']) && AccountTransactions::cents($data['tax_amount']) > AccountTransactions::cents($s->total_price)) {
                throw ValidationException::withMessages(['tax_amount' => 'Tax cannot exceed the total sale amount.']);
            }
            if (($data['sessions'] ?? 0) < $s->accountSessions()->whereNull('deleted_at')->count()) {
                throw ValidationException::withMessages(['sessions' => 'Session limit cannot be lower than the sessions already recorded.']);
            }
            $meta = $s->account_data ?? [];
            foreach (['tax_amount', 'balance_due_date', 'sessions', 'next_payable_amount', 'next_payable_date'] as $key) {
                $meta[$key] = $data[$key] ?? null;
            }
            foreach (['is_trial', 'is_course', 'is_recurring'] as $key) {
                $meta[$key] = $request->boolean($key);
            }
            $s->account_data = $meta;
            $s->save();
        });

        return back()->with('status', 'Billing details saved.');
    }

    public function deleteSession(AccountSession $session, BranchContext $context): RedirectResponse
    {
        DB::transaction(function () use ($session, $context): void {
            (new AccountRegisters([], $context))->subscriptions()->whereKey($session->subscription_id)->lockForUpdate()->firstOrFail();
            $record = AccountSession::query()->whereIn('branch_id', $context->branches()->pluck('id'))->lockForUpdate()->findOrFail($session->id);
            abort_if($record->deleted_at, 422, 'This session has already been deleted.');
            $record->deleted_at = now();
            $record->save();
        });

        return back()->with('status', 'Session moved to Deleted Session Register.');
    }

    public function editReceipt(Request $request, AccountReceipt $receipt, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'payment_mode' => ['required', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))], 'note' => ['nullable', 'string', 'max:3000']]);
        DB::transaction(function () use ($receipt, $context, $data): void {
            $s = (new AccountRegisters([], $context))->subscriptions()->whereKey($receipt->subscription_id)->lockForUpdate()->firstOrFail();
            abort_if($s->archived_at || $s->cancelled_at, 422, 'Closed subscriptions cannot be edited.');
            $r = AccountReceipt::query()->where('branch_id', $s->branch_id)->where('kind', 'payment')->whereNull('voided_at')->lockForUpdate()->findOrFail($receipt->id);
            $access = app(StaffAccess::class);
            abort_if($access->isStaff() && $r->paid_on->toDateString() !== $data['date'] && ! $access->has('subscriptions.receipt_date'), 403);
            $new = AccountTransactions::cents($s->paid_amount) - AccountTransactions::cents($r->amount) + AccountTransactions::cents($data['amount']);
            if ($new + AccountTransactions::cents($s->written_off) > AccountTransactions::cents($s->total_price)) {
                throw ValidationException::withMessages(['amount' => 'Receipt would exceed the bill amount.']);
            }
            $snapshot = (new AccountRegisters([], $context))->row($r)['cells'];
            $event = new AccountEvent(['occurred_on' => today(), 'data' => $snapshot]);
            $event->kind = 'receipt-register-log';
            $event->branch_id = $s->branch_id;
            $event->subscription_id = $s->id;
            $event->created_by = request()->user()->id;
            $event->save();
            $r->fill(['amount' => $data['amount'], 'paid_on' => $data['date'], 'payment_mode' => $data['payment_mode'], 'note' => $data['note'] ?? null])->save();
            $s->paid_amount = $new / 100;
            $s->payment_status = $new + AccountTransactions::cents($s->written_off) >= AccountTransactions::cents($s->total_price) ? 'paid' : 'pending';
            $s->save();
        });

        return back()->with('status', 'Receipt updated; the previous values are retained in Receipt Register Log.');
    }
}
