<?php

namespace App\Support;

use App\Models\EnquiryFollowUp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The choices of the follow-up dashboard, applied the same way to the list and the CSV export.
 */
class FollowUpFilter
{
    /**
     * "What would you like to do?" options.
     *
     * @var array<string, string>
     */
    public const array MODES = [
        'due' => 'Missed / Due Follow Ups',
        'done' => 'Follow Ups Done',
        'expected' => 'Expected Follow Ups',
    ];

    /**
     * Call responses that can be picked for follow ups already done.
     *
     * @var array<string, string>
     */
    public const array RESPONSES = [
        'follow_up_again' => 'Follow Ups Done',
        'not_interested' => 'Not Interested',
        'successful' => 'Successful',
    ];

    /**
     * Value of the staff filters that matches follow-ups with no staff member.
     */
    public const string SYSTEM = 'system';

    /**
     * @param  array<string, mixed>  $values  Validated query-string values.
     */
    public function __construct(public readonly array $values) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    public function mode(): string
    {
        return $this->get('mode', 'due');
    }

    /**
     * Whether any filter beyond the mode is set.
     */
    public function isFiltered(): bool
    {
        return collect($this->values)->except('mode')->filter(fn (mixed $value): bool => $value !== null && $value !== '')->isNotEmpty();
    }

    /**
     * Apply the mode and every filter.
     *
     * @param  Builder<EnquiryFollowUp>  $query
     * @return Builder<EnquiryFollowUp>
     */
    public function apply(Builder $query): Builder
    {
        $from = $this->get('from') ? Carbon::parse($this->get('from')) : null;
        $to = $this->get('to') ? Carbon::parse($this->get('to')) : null;

        match ($this->mode()) {
            'due' => $query->pending()
                ->whereDate('next_followup_date', '<=', $to !== null && $to->lt(today()) ? $to : today())
                ->when($from, fn (Builder $query) => $query->whereDate('next_followup_date', '>=', $from)),
            'expected' => $query->pending()
                ->whereDate('next_followup_date', '>', today())
                ->when($from, fn (Builder $query) => $query->whereDate('next_followup_date', '>=', $from))
                ->when($to, fn (Builder $query) => $query->whereDate('next_followup_date', '<=', $to)),
            default => $query
                ->whereHas('enquiry', fn (Builder $query) => $query->active())
                ->when($from, fn (Builder $query) => $query->whereDate('created_at', '>=', $from))
                ->when($to, fn (Builder $query) => $query->whereDate('created_at', '<=', $to))
                ->when($this->get('response'), fn (Builder $query, string $response) => $response === 'not_interested'
                    ? $query->where('response', 'like', 'not_interested%')
                    : $query->where('response', $response)),
        };

        return $query
            ->when($this->get('assigned_to'), fn (Builder $query, string $value) => $this->whereStaff($query, 'assigned_to_id', $value))
            ->when($this->get('comment_by'), fn (Builder $query, string $value) => $this->whereStaff($query, 'created_by', $value))
            ->when($this->get('convertibility'), fn (Builder $query, string $value) => $query->where('convertibility', $value))
            ->when($this->get('type'), fn (Builder $query, string $value) => $query->where('type', $value))
            ->when($this->get('gender'), fn (Builder $query, string $value) => $query->whereRelation('enquiry', 'gender', $value))
            ->when($this->get('client_rep'), fn (Builder $query, string $value) => $query->whereRelation('enquiry', 'client_rep_id', $value))
            ->when($this->get('client_type'), fn (Builder $query, string $value) => $value === 'member'
                ? $query->whereRelation('enquiry', 'status', 'converted')
                : $query->whereRelation('enquiry', 'status', '!=', 'converted'));
    }

    /**
     * Order due and expected follow-ups by date (oldest first), and done ones newest first.
     *
     * @param  Builder<EnquiryFollowUp>  $query
     * @return Builder<EnquiryFollowUp>
     */
    public function order(Builder $query): Builder
    {
        return $this->mode() === 'done'
            ? $query->latest()->latest('id')
            : $query->orderBy('next_followup_date')->orderBy('id');
    }

    /**
     * @param  Builder<EnquiryFollowUp>  $query
     */
    private function whereStaff(Builder $query, string $column, string $value): void
    {
        $value === self::SYSTEM ? $query->whereNull($column) : $query->where($column, $value);
    }
}
