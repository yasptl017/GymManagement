<?php

namespace App\Support;

use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The invoice date range, search and filters of the subscription list, applied
 * the same way to the list, its summary counts and its CSV export.
 */
class SubscriptionFilter
{
    /**
     * Status filters, keyed by query-string value. Each is a scope on Subscription.
     *
     * @var array<string, string>
     */
    public const array STATUSES = [
        'active' => 'Active Subscriptions',
        'pending' => 'Pending Subscriptions',
        'expired' => 'Expired Subscriptions',
        'about_to_expire' => 'About to expire',
        'retained' => 'Retained Subscriptions',
        'used' => 'Used Subscriptions',
    ];

    /**
     * Fields that count as a filter, on top of the date range.
     *
     * @var list<string>
     */
    private const array FILTER_FIELDS = ['gender', 'status', 'payment_status', 'bounced'];

    /**
     * @param  array<string, mixed>  $values  Validated query-string values.
     */
    public function __construct(public readonly array $values) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    /**
     * The values of a multi-choice filter.
     *
     * @return list<string>
     */
    public function selected(string $key): array
    {
        return array_values((array) $this->get($key, []));
    }

    public function from(): Carbon
    {
        return $this->get('from') ? Carbon::parse($this->get('from')) : Carbon::today()->subMonth();
    }

    public function to(): Carbon
    {
        return $this->get('to') ? Carbon::parse($this->get('to')) : Carbon::today();
    }

    /**
     * The invoice date range as shown to the user, e.g. "November 15, 2026 - December 15, 2026".
     */
    public function rangeLabel(): string
    {
        return $this->from()->format('F j, Y').' - '.$this->to()->format('F j, Y');
    }

    /**
     * How many of the popup's filters are in use, for the filter button's badge.
     */
    public function activeFilterCount(): int
    {
        return collect(self::FILTER_FIELDS)->filter(fn (string $field): bool => filled($this->get($field)))->count();
    }

    /**
     * Restrict to the invoice date range and search only, as the summary counts are.
     *
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function applyRange(Builder $query): Builder
    {
        $search = trim((string) $this->get('search', ''));
        $invoiceId = preg_match('/^(?:INV-?)?0*(\d+)$/i', $search, $matches) === 1 ? (int) $matches[1] : null;

        return $query
            ->whereDate('invoice_date', '>=', $this->from())
            ->whereDate('invoice_date', '<=', $this->to())
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('plan_name', 'like', "%{$search}%")
                ->when($invoiceId !== null, fn (Builder $query) => $query->orWhere('id', $invoiceId))
                ->orWhereHas('member', fn (Builder $query) => $query
                    ->where('mobile', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhere('customer_first_name', 'like', "%{$search}%")
                    ->orWhere('customer_last_name', 'like', "%{$search}%"))));
    }

    /**
     * Apply every filter and order newest invoice first.
     *
     * @param  Builder<Subscription>  $query
     * @return Builder<Subscription>
     */
    public function apply(Builder $query): Builder
    {
        $statuses = $this->selected('status');

        return $this->applyRange($query)
            ->when($this->selected('gender'), fn (Builder $query, array $genders) => $query->whereHas(
                'member',
                fn (Builder $query) => $query->whereIn('gender', $genders),
            ))
            ->when($statuses, fn (Builder $query) => $query->where(function (Builder $query) use ($statuses): void {
                foreach ($statuses as $status) {
                    $query->orWhere(fn (Builder $query) => match ($status) {
                        'active' => $query->active(),
                        'pending' => $query->pending(),
                        'expired' => $query->expired(),
                        'about_to_expire' => $query->aboutToExpire(),
                        'retained' => $query->retained(),
                        'used' => $query->used(),
                    });
                }
            }))
            ->when($this->selected('payment_status'), fn (Builder $query, array $paymentStatuses) => $query->whereIn('payment_status', $paymentStatuses))
            ->when($this->get('bounced'), fn (Builder $query) => $query->where('is_bounced', true))
            ->orderByDesc('invoice_date')
            ->orderByDesc('id');
    }
}
