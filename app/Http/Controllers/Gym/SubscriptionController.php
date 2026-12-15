<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListSubscriptionsRequest;
use App\Models\Subscription;
use App\Support\BranchContext;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionController extends Controller
{
    /**
     * List the subscriptions invoiced in the chosen range (the last month by default).
     */
    public function index(ListSubscriptionsRequest $request, BranchContext $branchContext): View
    {
        $filter = $request->filter();

        $subscriptions = $filter->apply($this->inScope($branchContext))
            ->with(['member', 'branch'])
            ->paginate(25)
            ->withQueryString();

        return view('gym.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'summary' => $this->summary($filter->applyRange($this->inScope($branchContext))),
            'filter' => $filter,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Download the filtered subscriptions as a CSV file.
     */
    public function export(ListSubscriptionsRequest $request, BranchContext $branchContext): StreamedResponse
    {
        $subscriptions = $request->filter()->apply($this->inScope($branchContext))->with(['member', 'branch']);

        return response()->streamDownload(function () use ($subscriptions): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, ['Invoice No.', 'Invoice Date', 'Customer Name', 'Mobile', 'Plan Name', 'Start Date', 'End Date', 'Plan Status', 'Total Price', 'Paid Price', 'Balance Price', 'Payment Status', 'Branch']);

            foreach ($subscriptions->lazy(200) as $subscription) {
                fputcsv($output, array_map(Csv::safeCell(...), [
                    $subscription->invoice_number,
                    $subscription->invoice_date->toDateString(),
                    $subscription->member->customer_name,
                    $subscription->member->contact_number,
                    $subscription->plan_name,
                    $subscription->start_date->toDateString(),
                    $subscription->end_date->toDateString(),
                    Subscription::STATUSES[$subscription->status],
                    $subscription->total_price,
                    $subscription->paid_amount,
                    $subscription->balance,
                    Subscription::PAYMENT_STATUSES[$subscription->payment_status] ?? $subscription->payment_status,
                    $subscription->branch->name,
                ]));
            }

            fclose($output);
        }, 'subscriptions-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Subscriptions of the selected branch, or of all branches.
     *
     * @return Builder<Subscription>
     */
    private function inScope(BranchContext $branchContext): Builder
    {
        return Subscription::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'));
    }

    /**
     * Counts for the summary buttons, over the date range and search only.
     *
     * @param  Builder<Subscription>  $query
     * @return array{total: int, active: int, pending: int, expired: int, pending_payment: int}
     */
    private function summary(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->active()->count(),
            'pending' => (clone $query)->pending()->count(),
            'expired' => (clone $query)->expired()->count(),
            'pending_payment' => (clone $query)->where('payment_status', 'pending')->count(),
        ];
    }
}
