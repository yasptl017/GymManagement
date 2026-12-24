<?php

namespace App\Support;

use App\Models\AccountReceipt;
use App\Models\Enquiry;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Money and enquiry figures of a set of branches, each keyed by branch id.
 * The dashboard adds them up; the Branch Analysis lists them branch by branch.
 */
class GymFigures
{
    /**
     * @param  list<int>  $branchIds
     */
    public function __construct(private readonly array $branchIds) {}

    /**
     * Money collected (payments less refunds) between two dates.
     *
     * @return Collection<int, float>
     */
    public function collected(?Carbon $from = null, ?Carbon $to = null): Collection
    {
        return $this->sums(
            AccountReceipt::query()
                ->whereNull('voided_at')
                ->whereIn('kind', ['payment', 'refund'])
                ->when($from, fn (Builder $query) => $query->whereDate('paid_on', '>=', $from))
                ->when($to, fn (Builder $query) => $query->whereDate('paid_on', '<=', $to)),
            'SUM(amount)',
        );
    }

    /**
     * Money still owed on open subscriptions.
     *
     * @return Collection<int, float>
     */
    public function balanceDue(): Collection
    {
        return $this->sums(
            $this->openSubscriptions(),
            'SUM(CASE WHEN total_price > paid_amount + written_off THEN total_price - paid_amount - written_off ELSE 0 END)',
        );
    }

    /**
     * What was billed (invoiced) between two dates.
     *
     * @return Collection<int, float>
     */
    public function billed(?Carbon $from = null, ?Carbon $to = null): Collection
    {
        return $this->sums(
            $this->openSubscriptions()
                ->when($from, fn (Builder $query) => $query->whereDate('invoice_date', '>=', $from))
                ->when($to, fn (Builder $query) => $query->whereDate('invoice_date', '<=', $to)),
            'SUM(total_price)',
        );
    }

    /**
     * Enquiries still open: not converted, without a membership and not deactivated.
     *
     * @return Collection<int, int>
     */
    public function openEnquiries(): Collection
    {
        return $this->counts(Enquiry::query()->prospects()->active()->where('status', 'open'));
    }

    /**
     * Enquiries dated on a day.
     *
     * @return Collection<int, int>
     */
    public function newEnquiries(Carbon $date): Collection
    {
        return $this->counts(Enquiry::query()->prospects()->whereDate('enquiry_date', $date));
    }

    /**
     * Subscriptions that are neither cancelled nor deleted.
     *
     * @return Builder<Subscription>
     */
    public function openSubscriptions(): Builder
    {
        return Subscription::query()->whereIn('branch_id', $this->branchIds)->whereNull('cancelled_at')->whereNull('archived_at');
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Collection<int, float>
     */
    private function sums(Builder $query, string $expression): Collection
    {
        return $query->whereIn('branch_id', $this->branchIds)
            ->selectRaw("branch_id, COALESCE({$expression}, 0) AS figure")
            ->groupBy('branch_id')
            ->toBase()
            ->pluck('figure', 'branch_id')
            ->map(fn (mixed $figure): float => round((float) $figure, 2));
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Collection<int, int>
     */
    private function counts(Builder $query): Collection
    {
        return $query->whereIn('branch_id', $this->branchIds)
            ->selectRaw('branch_id, COUNT(*) AS figure')
            ->groupBy('branch_id')
            ->toBase()
            ->pluck('figure', 'branch_id')
            ->map(fn (mixed $figure): int => (int) $figure);
    }
}
