<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\AccountFilterRequest;
use App\Http\Requests\Gym\SaveAccountExpenseRequest;
use App\Models\AccountExpense;
use App\Models\AccountPayroll;
use App\Models\AccountVendor;
use App\Support\AccountOptions;
use App\Support\BranchContext;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountExpenseController extends Controller
{
    public function index(AccountFilterRequest $request, BranchContext $context): View|StreamedResponse
    {
        $query = AccountExpense::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->with(['branch', 'vendor'])
            ->when($request->validated('search'), fn ($q, $s) => $q->where(fn ($match) => $match->where('title', 'like', '%'.$s.'%')->orWhereHas('vendor', fn ($vendor) => $vendor->where('name', 'like', '%'.$s.'%'))))
            ->when($request->validated('from'), fn ($q, $s) => $q->whereDate('expense_date', '>=', $s))
            ->when($request->validated('to'), fn ($q, $s) => $q->whereDate('expense_date', '<=', $s))
            ->when($request->validated('category'), fn ($q, $s) => $q->where('category', $s))
            ->when($request->validated('payment_mode'), fn ($q, $s) => $q->where('payment_mode', $s));
        if ($request->input('export') === 'csv') {
            return response()->streamDownload(function () use ($query): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Expense Date', 'Expense title', 'Vendor Name', 'Category', 'GST No.', 'Payment Type', 'Payment Price', 'GST Price', 'Final Price', 'Note'], escape: '');
                foreach ($query->orderBy('id')->lazy(200) as $item) {
                    fputcsv($out, array_map(Csv::safeCell(...), [$item->expense_date->toDateString(), $item->title, $item->vendor?->name, AccountOptions::CATEGORIES[$item->category] ?? $item->category, $item->gst_number, $item->payment_mode, $item->principal, $item->tax, $item->total, $item->note]), escape: '');
                } fclose($out);
            }, 'expenses.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('gym.accounts.expenses', ['items' => (clone $query)->orderByDesc('expense_date')->orderByDesc('id')->paginate(25)->withQueryString(), 'total' => (clone $query)->sum('total'), 'branches' => $context->branches(), 'selectedBranch' => $context->selected(), 'vendors' => AccountVendor::query()->whereIn('branch_id', $context->branches()->pluck('id'))->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(SaveAccountExpenseRequest $request): RedirectResponse
    {
        return $this->save($request, new AccountExpense);
    }

    public function update(SaveAccountExpenseRequest $request, AccountExpense $expense, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $expense->branch_id), 404);
        abort_if(AccountPayroll::query()->where('expense_id', $expense->id)->exists(), 422, 'Paid salary expenses cannot be edited independently of payroll.');

        return $this->save($request, $expense);
    }

    private function save(SaveAccountExpenseRequest $request, AccountExpense $expense): RedirectResponse
    {
        $expense->fill($request->safe()->except(['branch_id', 'vendor_id']));
        $expense->branch_id = $request->integer('branch_id');
        $expense->vendor_id = $request->validated('vendor_id');
        $expense->created_by ??= $request->user()->id;
        $expense->total = (round($request->float('principal') * 100) + round($request->float('tax') * 100)) / 100;
        $expense->save();

        return back()->with('status', 'Expense saved.');
    }

    public function bulk(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['integer', 'distinct']]);
        DB::transaction(function () use ($data, $context): void {
            $items = AccountExpense::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->whereKey($data['ids'])->lockForUpdate()->get();
            abort_unless($items->count() === count($data['ids']), 404);
            abort_if(AccountPayroll::query()->whereIn('expense_id', $data['ids'])->exists(), 422, 'Paid salary expenses cannot be deleted.');
            foreach ($items as $item) {
                $item->delete();
            }
        });

        return back()->with('status', 'Expenses deleted.');
    }

    public function show(AccountExpense $expense, BranchContext $context): View
    {
        abort_unless($context->branches()->contains('id', $expense->branch_id), 404);

        return view('gym.accounts.voucher', ['expense' => $expense->load(['branch', 'vendor', 'creator'])]);
    }
}
