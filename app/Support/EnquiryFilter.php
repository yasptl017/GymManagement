<?php

namespace App\Support;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The search, date range and filter-panel choices of the enquiry list,
 * applied the same way to the list, its counters and the CSV export.
 */
class EnquiryFilter
{
    /**
     * Filter-panel fields, in the order their chips are shown.
     *
     * @var list<string>
     */
    public const array PANEL_FIELDS = [
        'source_promotion', 'source_enquiry', 'gender', 'age_band', 'convertibility', 'status',
        'client_rep', 'on_trial', 'followup_stage', 'assigned_trainer', 'interested_in',
    ];

    /**
     * @param  array<string, mixed>  $values  Validated query-string values.
     */
    public function __construct(public readonly array $values) {}

    /**
     * Date-range presets, keyed by query-string value.
     *
     * @return array<string, array{label: string, from: ?Carbon, to: ?Carbon}>
     */
    public static function periods(): array
    {
        $today = Carbon::today();

        return [
            'all' => ['label' => 'All Data', 'from' => null, 'to' => null],
            'this_month' => ['label' => 'This Month', 'from' => $today->copy()->startOfMonth(), 'to' => $today],
            'last_month' => ['label' => 'Last Month', 'from' => $today->copy()->subMonthNoOverflow()->startOfMonth(), 'to' => $today->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            'last_30_days' => ['label' => 'Last 30 Days', 'from' => $today->copy()->subDays(30), 'to' => $today],
            'last_15_days' => ['label' => 'Last 15 Days', 'from' => $today->copy()->subDays(15), 'to' => $today],
            'last_7_days' => ['label' => 'Last 7 Days', 'from' => $today->copy()->subDays(7), 'to' => $today],
            'last_3_months' => ['label' => 'Last 3 Months', 'from' => $today->copy()->subMonthsNoOverflow(3)->addDay(), 'to' => $today],
            'last_6_months' => ['label' => 'Last 6 Months', 'from' => $today->copy()->subMonthsNoOverflow(6)->addDay(), 'to' => $today],
            'custom' => ['label' => 'Custom', 'from' => null, 'to' => null],
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    public function search(): string
    {
        return trim((string) $this->get('search', ''));
    }

    public function period(): string
    {
        return $this->get('period', 'all');
    }

    public function showsDeactivated(): bool
    {
        return $this->get('view') === 'deactivated';
    }

    /**
     * The selected date range, or nulls for "All Data".
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    public function dateRange(): array
    {
        if ($this->period() === 'custom') {
            return [
                $this->get('from') ? Carbon::parse($this->get('from')) : null,
                $this->get('to') ? Carbon::parse($this->get('to')) : null,
            ];
        }

        $preset = self::periods()[$this->period()] ?? self::periods()['all'];

        return [$preset['from'], $preset['to']];
    }

    /**
     * A human-readable description of the date range.
     */
    public function dateRangeLabel(): string
    {
        [$from, $to] = $this->dateRange();
        $label = self::periods()[$this->period()]['label'] ?? 'All Data';

        if ($from === null && $to === null) {
            return $label;
        }

        return sprintf('%s (%s - %s)', $label, $from?->format('d M Y') ?? 'start', $to?->format('d M Y') ?? 'today');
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
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '' && $value !== [])
            ->all();
    }

    /**
     * Apply every filter except the lead-status one, which the counters break down by.
     *
     * @param  Builder<Enquiry>  $query
     * @return Builder<Enquiry>
     */
    public function applyExceptStatus(Builder $query): Builder
    {
        $query->when($this->showsDeactivated(), fn (Builder $query) => $query->deactivated(), fn (Builder $query) => $query->active());

        $this->applySearch($query);
        $this->applyDateRange($query);

        return $query
            ->when($this->get('source_promotion'), fn (Builder $query, string $value) => $query->where('source_promotion', $value))
            ->when($this->get('source_enquiry'), fn (Builder $query, string $value) => $query->where('source_enquiry', $value))
            ->when($this->get('gender'), fn (Builder $query, string $value) => $query->where('gender', $value))
            ->when($this->get('followup_stage'), fn (Builder $query, string $value) => $query->where('followup_stage', $value))
            ->when($this->get('age_band'), fn (Builder $query, string $band) => $this->applyAgeBand($query, $band))
            ->when($this->get('convertibility'), fn (Builder $query, string $value) => $query->whereHas(
                'latestFollowUp',
                fn (Builder $query) => $query->where('convertibility', $value),
            ))
            ->when($this->get('client_rep'), fn (Builder $query, string $value) => $value === 'none'
                ? $query->whereNull('client_rep_id')
                : $query->where('client_rep_id', $value))
            ->when($this->get('assigned_trainer'), fn (Builder $query, string $value) => $query->where('assigned_trainer_id', $value))
            ->when($this->get('on_trial'), fn (Builder $query, string $value) => $value === 'yes'
                ? $query->whereIn('followup_stage', EnquiryOptions::TRIAL_STAGES)
                : $query->where(fn (Builder $query) => $query
                    ->whereNull('followup_stage')
                    ->orWhereNotIn('followup_stage', EnquiryOptions::TRIAL_STAGES)))
            ->when($this->get('interested_in'), function (Builder $query, array $interests): void {
                $query->where(function (Builder $query) use ($interests): void {
                    foreach ($interests as $interest) {
                        $query->orWhereJsonContains('interested_in', $interest);
                    }
                });
            });
    }

    /**
     * Apply every filter, including lead status.
     *
     * @param  Builder<Enquiry>  $query
     * @return Builder<Enquiry>
     */
    public function apply(Builder $query): Builder
    {
        return $this->applyExceptStatus($query)
            ->when($this->get('status'), fn (Builder $query, string $status) => $query->where('status', $status));
    }

    /**
     * Match an enquiry code, a mobile number, an email, or every word of the customer's name.
     *
     * @param  Builder<Enquiry>  $query
     */
    private function applySearch(Builder $query): void
    {
        $search = $this->search();

        if ($search === '') {
            return;
        }

        $words = preg_split('/\s+/', $search, flags: PREG_SPLIT_NO_EMPTY);

        $codeId = preg_match('/^ENQ-?0*(\d+)$/i', $search, $matches) === 1 ? (int) $matches[1] : null;
        $legacyCode = Enquiry::legacyCodeFrom($search);

        $query->where(function (Builder $query) use ($search, $words, $codeId, $legacyCode): void {
            $query->when($codeId, fn (Builder $query, int $id) => $query->orWhere('id', $id))
                ->when($legacyCode, fn (Builder $query, string $code) => $query->orWhere('legacy_code', $code))
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('alternate_mobile', 'like', "%{$search}%")
                ->orWhere('customer_email', 'like', "%{$search}%")
                ->orWhere(function (Builder $query) use ($words): void {
                    foreach ($words as $word) {
                        $query->where(fn (Builder $query) => $query
                            ->where('customer_first_name', 'like', "%{$word}%")
                            ->orWhere('customer_last_name', 'like', "%{$word}%"));
                    }
                });
        });
    }

    /**
     * Limit by enquiry date, or by the latest follow-up's date.
     *
     * @param  Builder<Enquiry>  $query
     */
    private function applyDateRange(Builder $query): void
    {
        [$from, $to] = $this->dateRange();

        if ($from === null && $to === null) {
            return;
        }

        $limit = function (Builder $query, string $column) use ($from, $to): void {
            $query->when($from, fn (Builder $query) => $query->whereDate($column, '>=', $from))
                ->when($to, fn (Builder $query) => $query->whereDate($column, '<=', $to));
        };

        if ($this->get('date_basis') === 'follow_up') {
            $query->whereHas('latestFollowUp', fn (Builder $query) => $limit($query, 'next_followup_date'));

            return;
        }

        $limit($query, 'enquiry_date');
    }

    /**
     * Limit to customers whose age today falls in the band, e.g. "25-34".
     *
     * @param  Builder<Enquiry>  $query
     */
    private function applyAgeBand(Builder $query, string $band): void
    {
        [$youngest, $oldest] = array_map('intval', explode('-', $band));

        $query->whereDate('date_of_birth', '<=', Carbon::today()->subYears($youngest))
            ->whereDate('date_of_birth', '>', Carbon::today()->subYears($oldest + 1));
    }
}
