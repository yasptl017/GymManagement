<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;

/**
 * The search, entry-date range and filters of the My Members and Client DataBase
 * lists, applied the same way to each list and its CSV export.
 */
class ClientFilter
{
    /**
     * Members Status choices, keyed by query-string value.
     *
     * @var array<string, string>
     */
    public const array MEMBER_STATUSES = [
        'live' => 'Live Members',
        'pending' => 'Members with Pending Subscription',
        'inactive' => 'Inactive Members',
        'without' => 'Members Without Subscription',
    ];

    /**
     * Client Type choices, keyed by query-string value.
     *
     * @var array<string, string>
     */
    public const array CLIENT_TYPES = ['enquiry' => 'Enquiry', 'member' => 'Member'];

    /**
     * Member Status checkboxes of the reference filter panel that pick a segment of clients.
     *
     * @var array<string, string>
     */
    public const array SEGMENTS = [
        'new_members' => 'New Members (this month)',
        'new_enquiries' => 'New Inquiries (this month)',
        'never_checked_in' => 'Never Checked-In',
        'retained' => 'Members Retained',
        'bounced' => 'Bounced Members',
    ];

    /**
     * Filter-panel fields, in the order their chips are shown.
     *
     * @var list<string>
     */
    public const array PANEL_FIELDS = [
        'source_promotion', 'gender', 'employment_status', 'convertibility', 'client_rep', 'assigned_trainer',
        'member_status', 'service', 'client_type', 'batch', 'plan', 'age_band', 'level', 'segment',
    ];

    /**
     * @param  array<string, mixed>  $values  Validated query-string values.
     */
    public function __construct(public readonly array $values) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    public function search(): string
    {
        return trim((string) $this->get('search', ''));
    }

    public function showsDeactivated(): bool
    {
        return $this->get('view') === 'deactivated';
    }

    /**
     * Filter-panel values that are set, keyed by field.
     *
     * @return array<string, mixed>
     */
    public function activePanelFilters(): array
    {
        return collect(self::PANEL_FIELDS)
            ->mapWithKeys(fn (string $field): array => [$field => $this->get($field)])
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
            ->all();
    }

    /**
     * Apply the search, entry dates and filter panel.
     *
     * @param  Builder<Enquiry>  $query
     * @return Builder<Enquiry>
     */
    public function apply(Builder $query): Builder
    {
        $search = $this->search();
        $codeId = $search !== '' && preg_match('/^ENQ-?\d+$/i', $search) === 1 ? Enquiry::idFromCode($search) : null;

        return $query
            ->when($this->showsDeactivated(), fn (Builder $query) => $query->deactivated(), fn (Builder $query) => $query->active())
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->when($codeId, fn (Builder $query, int $id) => $query->orWhere('id', $id))
                ->when(Enquiry::legacyCodeFrom($search), fn (Builder $query, string $code) => $query->orWhere('legacy_code', $code))
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('alternate_mobile', 'like', "%{$search}%")
                ->orWhere('customer_email', 'like', "%{$search}%")))
            ->when($this->get('from'), fn (Builder $query, string $from) => $query->whereDate('enquiry_date', '>=', $from))
            ->when($this->get('to'), fn (Builder $query, string $to) => $query->whereDate('enquiry_date', '<=', $to))
            ->when($this->get('source_promotion'), fn (Builder $query, string $value) => $query->where('source_promotion', $value))
            ->when($this->get('gender'), fn (Builder $query, string $value) => $query->where('gender', $value))
            ->when($this->get('employment_status'), fn (Builder $query, string $value) => $query->where('employment_status', $value))
            ->when($this->get('convertibility'), fn (Builder $query, string $value) => $query->whereHas(
                'latestFollowUp',
                fn (Builder $query) => $query->where('convertibility', $value),
            ))
            ->when($this->get('client_rep'), fn (Builder $query, string $value) => $value === 'none'
                ? $query->whereNull('client_rep_id')
                : $query->where('client_rep_id', $value))
            ->when($this->get('assigned_trainer'), fn (Builder $query, string $value) => $query->where('assigned_trainer_id', $value))
            ->when($this->get('batch'), fn (Builder $query, string $value) => $value === 'none'
                ? $query->whereNull('batch_id')
                : $query->where('batch_id', $value))
            ->when($this->get('client_type'), fn (Builder $query, string $value) => $value === 'member' ? $query->members() : $query->prospects())
            ->when($this->get('member_status'), fn (Builder $query, string $value) => self::whereMemberStatus($query, $value))
            ->when($this->get('service'), fn (Builder $query, string $value) => $query->whereHas(
                'subscriptions',
                fn (Builder $query) => $query->whereHas('membershipPlan', fn (Builder $plan) => $plan->whereJsonContains('categories', $value)),
            ))
            ->when($this->get('plan'), fn (Builder $query, string $value) => $query->whereHas('subscriptions', fn (Builder $query) => $query->where('membership_plan_id', $value)))
            ->when($this->get('level'), fn (Builder $query, string $value) => $query->where('fitness_level', (int) $value))
            ->when($this->get('age_band'), function (Builder $query, string $band): void {
                [$lower, $upper] = array_map('intval', explode('-', $band));
                $query->whereDate('date_of_birth', '>', today()->subYears($upper + 1))->whereDate('date_of_birth', '<=', today()->subYears($lower));
            })
            ->when($this->get('segment'), fn (Builder $query, string $segment) => self::whereSegment($query, $segment));
    }

    /**
     * Limit clients to one of the SEGMENTS.
     *
     * @param  Builder<Enquiry>  $query
     * @return Builder<Enquiry>
     */
    public static function whereSegment(Builder $query, string $segment): Builder
    {
        $monthStart = today()->startOfMonth();

        return match ($segment) {
            'new_members' => $query->whereHas('subscriptions', fn (Builder $query) => $query->where('is_renewal', false)->whereDate('invoice_date', '>=', $monthStart)),
            'new_enquiries' => $query->whereDate('enquiry_date', '>=', $monthStart),
            'never_checked_in' => $query->whereHas('subscriptions')->whereDoesntHave('attendances'),
            'retained' => $query->whereHas('subscriptions', fn (Builder $query) => $query->where('is_renewal', true)),
            default => $query->whereHas('subscriptions', fn (Builder $query) => $query->where('is_bounced', true)),
        };
    }

    /**
     * Limit members to one of the MEMBER_STATUSES by their subscriptions.
     *
     * @param  Builder<Enquiry>  $query
     * @return Builder<Enquiry>
     */
    public static function whereMemberStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'live' => $query->whereHas('subscriptions', fn (Builder $query) => $query->active()),
            'pending' => $query->whereHas('subscriptions', fn (Builder $query) => $query->pending()),
            'inactive' => $query->whereHas('subscriptions')
                ->whereDoesntHave('subscriptions', fn (Builder $query) => $query->where(fn (Builder $query) => $query->active()->orWhere(fn (Builder $query) => $query->pending()))),
            default => $query->whereDoesntHave('subscriptions'),
        };
    }

    /**
     * A subscription's place in the Members Status filter, for display.
     */
    public static function subscriptionStatusLabel(?Subscription $subscription): string
    {
        return match ($subscription?->status) {
            null => 'No Subscription',
            'active' => 'Live',
            'pending' => 'Pending',
            default => 'Inactive',
        };
    }
}
