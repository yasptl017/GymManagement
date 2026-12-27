<?php

namespace App\Support;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The birthday range, search and filters of the member birthday list, applied
 * the same way to the list and its CSV export. Only the day and month of the
 * range count: a birthday in it falls in every year.
 */
class MemberBirthdayFilter
{
    /**
     * Member status choices, keyed by query-string value.
     *
     * @var array<string, string>
     */
    public const array MEMBER_STATUSES = ['live' => 'Live Members', 'inactive' => 'Inactive Members'];

    /**
     * Fields that count as a filter (the birthday range is always set).
     *
     * @var list<string>
     */
    private const array FILTER_FIELDS = ['search', 'source_promotion', 'gender', 'convertibility', 'member_status', 'client_rep', 'assigned_trainer', 'segment', 'age_band', 'level'];

    /**
     * @param  array<string, mixed>  $values  Validated query-string values.
     */
    public function __construct(public readonly array $values) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }

    public function from(): Carbon
    {
        return $this->get('from') ? Carbon::parse($this->get('from')) : Carbon::today()->subDays(30);
    }

    public function to(): Carbon
    {
        return $this->get('to') ? Carbon::parse($this->get('to')) : Carbon::today();
    }

    /**
     * The birthday range as shown to the user, e.g. "November 14 - December 14".
     */
    public function rangeLabel(): string
    {
        return $this->from()->format('F j').' - '.$this->to()->format('F j');
    }

    public function isFiltered(): bool
    {
        return collect(self::FILTER_FIELDS)->contains(fn (string $field): bool => filled($this->get($field)))
            || $this->get('from') !== null
            || $this->get('to') !== null;
    }

    /**
     * Filter the query and order it by birthday, earliest in the range first.
     *
     * @param  Builder<Enquiry>  $query
     * @return Builder<Enquiry>
     */
    public function apply(Builder $query): Builder
    {
        $monthDay = $this->monthDayExpression();
        $from = $this->from()->format('m-d');
        $to = $this->to()->format('m-d');
        $wrapsYearEnd = $from > $to;
        $search = trim((string) $this->get('search', ''));

        $query->whereNotNull('date_of_birth');

        // A range of a year or more holds every birthday.
        if ($this->from()->diffInDays($this->to()) < 365) {
            $query->where(fn (Builder $query) => $wrapsYearEnd
                ? $query->whereRaw("{$monthDay} >= ?", [$from])->orWhereRaw("{$monthDay} <= ?", [$to])
                : $query->whereRaw("{$monthDay} between ? and ?", [$from, $to]));
        }

        return $query
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('mobile', 'like', "%{$search}%")
                ->orWhere('alternate_mobile', 'like', "%{$search}%")
                ->orWhere('customer_email', 'like', "%{$search}%")))
            ->when($this->get('source_promotion'), fn (Builder $query, string $value) => $query->where('source_promotion', $value))
            ->when($this->get('gender'), fn (Builder $query, string $value) => $query->where('gender', $value))
            ->when($this->get('convertibility'), fn (Builder $query, string $value) => $query->whereHas(
                'latestFollowUp',
                fn (Builder $query) => $query->where('convertibility', $value),
            ))
            ->when($this->get('member_status'), fn (Builder $query, string $value) => $value === 'live'
                ? $query->active()
                : $query->deactivated())
            ->when($this->get('client_rep'), fn (Builder $query, string $value) => $query->where('client_rep_id', $value))
            ->when($this->get('assigned_trainer'), fn (Builder $query, string $value) => $query->where('assigned_trainer_id', $value))
            ->when($this->get('segment'), fn (Builder $query, string $segment) => ClientFilter::whereSegment($query, $segment))
            ->when($this->get('level'), fn (Builder $query, string $value) => $query->where('fitness_level', (int) $value))
            ->when($this->get('age_band'), function (Builder $query, string $band): void {
                [$lower, $upper] = array_map('intval', explode('-', $band));
                $query->whereDate('date_of_birth', '>', today()->subYears($upper + 1))->whereDate('date_of_birth', '<=', today()->subYears($lower));
            })
            ->orderByRaw("case when {$monthDay} >= ? then 0 else 1 end", [$wrapsYearEnd ? $from : '00-00'])
            ->orderByRaw($monthDay)
            ->orderBy('customer_first_name')
            ->orderBy('id');
    }

    /**
     * The "MM-DD" of the date of birth, in the database's dialect.
     */
    private function monthDayExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%m-%d', date_of_birth)"
            : "date_format(date_of_birth, '%m-%d')";
    }
}
