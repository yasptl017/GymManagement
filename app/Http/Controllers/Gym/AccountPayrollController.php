<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\AccountExpense;
use App\Models\AccountPayroll;
use App\Models\User;
use App\Support\AccountPayrollCalculator;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountPayrollController extends Controller
{
    public function calculator(Request $request, BranchContext $context, AccountPayrollCalculator $calculator): View|RedirectResponse
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'type' => ['nullable', Rule::in(['staff', 'trainer'])], 'branch_id' => ['nullable', 'integer', Rule::in($context->branches()->pluck('id')->all())], 'command' => ['nullable', Rule::in(['calculate', 'save'])], 'ids' => ['nullable', 'array', 'max:100'], 'ids.*' => ['integer', 'distinct'], 'rows' => ['nullable', 'array'], 'rows.*.basic' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999'], 'rows.*.bonus' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999']]);
        $from = Carbon::parse($data['from'] ?? today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($data['to'] ?? today()->endOfMonth())->startOfDay();
        abort_unless($from->format('Y-m') === $to->format('Y-m'), 422, 'Select a date range within one calendar month.');
        $type = $data['type'] ?? 'staff';
        $employees = $calculator->employees($context, $type);
        $rows = $employees->map(fn ($u) => $calculator->calculate($u, $from, $to, $context, $data['rows'][$u->id] ?? []));
        if ($request->isMethod('post') && ($data['command'] ?? null) === 'save') {
            abort_if(app(StaffAccess::class)->isStaff() && ! app(StaffAccess::class)->has('payroll.add'), 403);
            $ids = $data['ids'] ?? [];
            abort_unless(count($ids) > 0, 422, 'Select at least one employee.');
            abort_unless($employees->whereIn('id', $ids)->count() === count($ids), 404);
            $branch = $context->branches()->firstWhere('id', $data['branch_id'] ?? $context->selected()?->id) ?? $context->branches()->first();
            abort_unless($branch, 422, 'Select a branch.');
            DB::transaction(function () use ($rows, $ids, $branch, $from, $to): void {
                foreach ($rows->whereIn('user_id', $ids) as $row) {
                    User::query()->whereKey($row['user_id'])->lockForUpdate()->firstOrFail();
                    $entry = AccountPayroll::query()->where('user_id', $row['user_id'])->where('from_date', $from)->where('to_date', $to)->lockForUpdate()->first();
                    abort_if($entry?->paid_on, 422, 'Paid payroll cannot be recalculated.');
                    abort_if(AccountPayroll::query()->where('user_id', $row['user_id'])->where('from_date', '<=', $to)->where('to_date', '>=', $from)->when($entry, fn ($q) => $q->whereKeyNot($entry->id))->exists(), 422, 'An overlapping payroll period already exists.');
                    $entry ??= new AccountPayroll;
                    $entry->branch_id = $branch->id;
                    $entry->user_id = $row['user_id'];
                    $entry->fill(['from_date' => $from, 'to_date' => $to, 'calculation' => $row, 'payable' => $row['payable']])->save();
                }
            });

            return redirect()->route('gym.accounts.payroll.index')->with('status', 'Payroll saved.');
        }

        return view('gym.accounts.payroll', ['calculator' => true, 'rows' => $rows, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'type' => $type, 'branches' => $context->branches(), 'selectedBranch' => $context->selected()]);
    }

    public function index(Request $request, BranchContext $context): View|StreamedResponse
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'export' => ['nullable', Rule::in(['csv'])]]);
        $q = AccountPayroll::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->with('user')->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('to_date', '>=', $v))->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('from_date', '<=', $v))->orderByDesc('from_date')->orderBy('id');
        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($q): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['From', 'To', 'Employee', 'Paid Date', 'Paid Days', 'Present Days', 'Absent Days', 'Late Marks', 'Paid Leaves', 'Holidays', 'Basic Salary', 'PT Commission', 'Sales Commission', 'Bonus', 'Deduction', 'Payable'], escape: '');
                foreach ($q->lazy(200) as $p) {
                    $c = $p->calculation;
                    fputcsv($out, array_map(Csv::safeCell(...), [$p->from_date->toDateString(), $p->to_date->toDateString(), $p->user->name, $p->paid_on?->toDateString(), $c['paid_days'], $c['present'], $c['absent'], $c['late'], $c['paid_leaves'], $c['holidays'], $c['base_salary'], $c['pt_commission'], $c['sales_commission'], $c['bonus'], $c['deduction'], $p->payable]), escape: '');
                } fclose($out);
            }, 'payroll.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('gym.accounts.payroll', ['calculator' => false, 'payrolls' => $q->paginate(25)->withQueryString(), 'from' => $data['from'] ?? null, 'to' => $data['to'] ?? null, 'selectedBranch' => $context->selected()]);
    }

    public function paid(Request $request, AccountPayroll $payroll, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']]);
        DB::transaction(function () use ($payroll, $context, $data): void {
            $p = AccountPayroll::query()->whereIn('branch_id', $context->branches()->pluck('id'))->lockForUpdate()->findOrFail($payroll->id);
            abort_if($p->paid_on, 422, 'This payroll is already paid.');
            $expense = new AccountExpense(['title' => 'Salary: '.$p->user->name, 'expense_date' => $data['paid_on'], 'category' => '1', 'payment_mode' => 'OL', 'principal' => $p->payable, 'tax' => 0, 'note' => 'Payroll '.$p->from_date->toDateString().' to '.$p->to_date->toDateString()]);
            $expense->branch_id = $p->branch_id;
            $expense->created_by = request()->user()->id;
            $expense->total = $p->payable;
            $expense->save();
            $p->expense_id = $expense->id;
            $p->paid_on = $data['paid_on'];
            $p->save();
        });

        return back()->with('status', 'Payroll marked paid and salary expense recorded.');
    }

    public function settings(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['branch_id' => ['required', 'integer', Rule::in($context->branches()->pluck('id')->all())], 'trainer_grace' => ['required', 'integer', 'between:0,180'], 'staff_grace' => ['required', 'integer', 'between:0,180']]);
        $branch = $context->branches()->firstWhere('id', $data['branch_id']);
        DB::transaction(function () use ($branch, $data): void {
            $locked = $branch->newQuery()->lockForUpdate()->findOrFail($branch->id);
            $profile = $locked->profile ?? [];
            $profile['payroll'] = ['trainer_grace' => $data['trainer_grace'], 'staff_grace' => $data['staff_grace']];
            $locked->profile = $profile;
            $locked->save();
        });

        return back()->with('status', 'Payroll settings saved.');
    }

    public function destroy(AccountPayroll $payroll, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $payroll->branch_id), 404);
        abort_if($payroll->paid_on, 422, 'Paid payroll cannot be deleted.');
        $payroll->delete();

        return back()->with('status', 'Payroll deleted.');
    }
}
