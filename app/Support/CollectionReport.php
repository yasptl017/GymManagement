<?php

namespace App\Support;

use App\Models\AccountReceipt;
use App\Models\Subscription;
use Illuminate\Support\Carbon;

/**
 * The Collection Report's downloads: collections, sales, and receipts changed in a date range.
 */
class CollectionReport
{
    /**
     * @param  list<int>  $branchIds
     * @param  list<int>  $ptPlanIds
     */
    public function __construct(private readonly array $branchIds, private readonly array $ptPlanIds) {}

    /**
     * The report's columns and its rows, each row keyed by column.
     *
     * @return array{columns: list<string>, rows: list<array<string, string>>}
     */
    public function build(string $report, Carbon $from, Carbon $to): array
    {
        return match ($report) {
            'sales' => $this->sales($from, $to),
            'receipts' => $this->updatedReceipts($from, $to),
            default => $this->collection($from, $to),
        };
    }

    /**
     * @return array{columns: list<string>, rows: list<array<string, string>>}
     */
    private function collection(Carbon $from, Carbon $to): array
    {
        $columns = ['Receipt No', 'Paid On', 'Client ID', 'Client Name', 'Mobile', 'Invoice No', 'Plan', 'Service', 'Type', 'Payment Mode', 'Amount', 'Received By'];
        $rows = AccountReceipt::query()->whereIn('branch_id', $this->branchIds)->whereNull('voided_at')->whereIn('kind', ['payment', 'refund'])
            ->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)
            ->with(['subscription.member', 'creator:id,name'])->orderBy('paid_on')->orderBy('id')->get()
            ->map(fn (AccountReceipt $receipt): array => array_combine($columns, array_map('strval', [
                $receipt->id,
                $receipt->paid_on?->toDateString(),
                $receipt->subscription?->member?->code,
                $this->clientName($receipt->subscription),
                $receipt->subscription?->member?->mobile,
                $receipt->subscription?->invoice_number,
                $receipt->subscription?->plan_name,
                $this->service($receipt->subscription),
                $receipt->subscription?->is_renewal ? 'Renewal' : 'New',
                AccountOptions::PAYMENT_MODES[$receipt->payment_mode] ?? $receipt->payment_mode,
                number_format((float) $receipt->amount, 2, '.', ''),
                $receipt->creator?->name,
            ])))->all();

        return ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * @return array{columns: list<string>, rows: list<array<string, string>>}
     */
    private function sales(Carbon $from, Carbon $to): array
    {
        $columns = ['Invoice No', 'Invoice Date', 'Client ID', 'Client Name', 'Mobile', 'Plan', 'Service', 'Type', 'Start Date', 'End Date', 'Bill Amount', 'Paid', 'Balance', 'Status', 'Bill Rep', 'Client Rep'];
        $rows = Subscription::query()->whereIn('branch_id', $this->branchIds)->whereNull('archived_at')
            ->whereDate('invoice_date', '>=', $from)->whereDate('invoice_date', '<=', $to)
            ->with(['member.clientRep:id,name', 'creator:id,name'])->orderBy('invoice_date')->orderBy('id')->get()
            ->map(fn (Subscription $subscription): array => array_combine($columns, array_map('strval', [
                $subscription->invoice_number,
                $subscription->invoice_date?->toDateString(),
                $subscription->member?->code,
                $this->clientName($subscription),
                $subscription->member?->mobile,
                $subscription->plan_name,
                $this->service($subscription),
                $subscription->is_renewal ? 'Renewal' : 'New',
                $subscription->start_date?->toDateString(),
                $subscription->end_date?->toDateString(),
                number_format((float) $subscription->total_price, 2, '.', ''),
                number_format((float) $subscription->paid_amount, 2, '.', ''),
                $subscription->balance,
                $subscription->cancelled_at ? 'Cancelled' : ucfirst($subscription->status),
                $subscription->creator?->name,
                $subscription->member?->clientRep?->name,
            ])))->all();

        return ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * @return array{columns: list<string>, rows: list<array<string, string>>}
     */
    private function updatedReceipts(Carbon $from, Carbon $to): array
    {
        $columns = ['Receipt No', 'Paid On', 'Client ID', 'Client Name', 'Invoice No', 'Kind', 'Payment Mode', 'Amount', 'Voided On', 'Created On', 'Updated On'];
        $rows = AccountReceipt::query()->whereIn('branch_id', $this->branchIds)
            ->whereBetween('updated_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->with('subscription.member')->orderBy('updated_at')->orderBy('id')->get()
            ->map(fn (AccountReceipt $receipt): array => array_combine($columns, array_map('strval', [
                $receipt->id,
                $receipt->paid_on?->toDateString(),
                $receipt->subscription?->member?->code,
                $this->clientName($receipt->subscription),
                $receipt->subscription?->invoice_number,
                ucfirst((string) $receipt->kind),
                AccountOptions::PAYMENT_MODES[$receipt->payment_mode] ?? $receipt->payment_mode,
                number_format((float) $receipt->amount, 2, '.', ''),
                $receipt->voided_at?->toDateTimeString(),
                $receipt->created_at?->toDateTimeString(),
                $receipt->updated_at?->toDateTimeString(),
            ])))->all();

        return ['columns' => $columns, 'rows' => $rows];
    }

    private function clientName(?Subscription $subscription): string
    {
        return trim(($subscription?->member?->customer_first_name ?? '').' '.($subscription?->member?->customer_last_name ?? ''));
    }

    private function service(?Subscription $subscription): string
    {
        return in_array((int) $subscription?->membership_plan_id, $this->ptPlanIds, true) ? 'PT' : 'Gym';
    }
}
