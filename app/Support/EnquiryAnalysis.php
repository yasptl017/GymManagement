<?php

namespace App\Support;

use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Figures for the enquiry analysis page, over the active enquiries of the given branches.
 */
class EnquiryAnalysis
{
    /**
     * Age bands of open enquiries, in days since the enquiry: [label => [min, max]].
     *
     * @var array<string, array{0: int, 1: ?int}>
     */
    public const array OPEN_AGE_BANDS = [
        'Under 15 days' => [0, 14],
        '15 - 30 days' => [15, 30],
        '30 - 60 days' => [31, 60],
        '60 - 90 days' => [61, 90],
        'More than 90 days' => [91, null],
    ];

    /**
     * Follow-up count bands: [label => [min, max]].
     *
     * @var array<string, array{0: int, 1: ?int}>
     */
    public const array FOLLOW_UP_BANDS = [
        '0 - 1' => [0, 1],
        '2 - 5' => [2, 5],
        '6 - 10' => [6, 10],
        'Above 10' => [11, null],
    ];

    /**
     * @param  Collection<int, int>  $branchIds
     */
    public function __construct(private readonly Collection $branchIds) {}

    /**
     * Totals by status, new enquiries, the monthly average and open enquiries by age.
     *
     * @return array{total: int, open: int, lost: int, converted: int, new_last_30_days: int, average_per_month: int, open_by_age: array<string, int>}
     */
    public function overview(): array
    {
        $byStatus = $this->query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (int|string $total): int => (int) $total);

        $openDates = $this->query()->where('status', 'open')->toBase()->pluck('enquiry_date');

        return [
            'total' => $byStatus->sum(),
            'open' => $byStatus->get('open', 0),
            'lost' => $byStatus->get('lost', 0),
            'converted' => $byStatus->get('converted', 0),
            'new_last_30_days' => $this->query()->whereDate('enquiry_date', '>=', today()->subDays(30))->count(),
            'average_per_month' => $this->averagePerMonth(),
            'open_by_age' => collect(self::OPEN_AGE_BANDS)
                ->map(fn (array $band): int => $openDates
                    ->filter(fn (string $date): bool => $this->inBand((int) Carbon::parse($date)->diffInDays(today()), $band))
                    ->count())
                ->all(),
        ];
    }

    /**
     * Enquiry counts by status and gender, including an "all" row.
     *
     * @return array<string, array<string, int>>
     */
    public function genderByStatus(): array
    {
        $counts = $this->query()
            ->selectRaw('status, gender, count(*) as total')
            ->groupBy('status', 'gender')
            ->toBase()
            ->get();

        $row = fn (?string $status): array => collect(EnquiryOptions::keys('gender'))
            ->mapWithKeys(fn (string $gender): array => [$gender => (int) $counts
                ->where('gender', $gender)
                ->when($status, fn (Collection $rows) => $rows->where('status', $status))
                ->sum('total')])
            ->all();

        return [
            'all' => $row(null),
            'open' => $row('open'),
            'lost' => $row('lost'),
            'converted' => $row('converted'),
        ];
    }

    /**
     * Enquiry counts per month of the year, keyed 1 to 12.
     *
     * @return array<int, int>
     */
    public function monthly(int $year): array
    {
        $month = DB::connection()->getDriverName() === 'sqlite'
            ? "cast(strftime('%m', enquiry_date) as integer)"
            : 'month(enquiry_date)';

        $counts = $this->query()
            ->whereYear('enquiry_date', $year)
            ->selectRaw("{$month} as month, count(*) as total")
            ->groupByRaw($month)
            ->pluck('total', 'month');

        return collect(range(1, 12))
            ->mapWithKeys(fn (int $number): array => [$number => (int) ($counts[$number] ?? 0)])
            ->all();
    }

    /**
     * Years that can be charted, newest first: from the first enquiry to this year.
     *
     * @return list<int>
     */
    public function years(): array
    {
        $first = $this->query()->min('enquiry_date');
        $firstYear = $first ? Carbon::parse($first)->year : today()->year;

        return range(today()->year, min($firstYear, today()->year));
    }

    /**
     * Breakdowns for one side of the "This v/s That" comparison.
     *
     * @return array{total: int, gender: array<string, int>, sources: array<string, int>, conversions: array{open: int, converted: int, lost: int, rate: float}, follow_ups: array<string, int>, locations: array<string, int>}
     */
    public function segment(?Carbon $from, ?Carbon $to, ?string $clientRep): array
    {
        $segment = fn (): Builder => $this->query()
            ->when($from, fn (Builder $query) => $query->whereDate('enquiry_date', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('enquiry_date', '<=', $to))
            ->when($clientRep, fn (Builder $query, string $rep) => $rep === 'none'
                ? $query->whereNull('client_rep_id')
                : $query->where('client_rep_id', $rep));

        $countBy = fn (string $column): Collection => $segment()
            ->selectRaw("{$column} as value, count(*) as total")
            ->groupBy($column)
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(string) $row->value => (int) $row->total]);

        $statuses = $countBy('status');
        $genders = $countBy('gender');
        $total = $statuses->sum();
        $followUpCounts = $segment()->select('id')->withCount('followUps')->toBase()->pluck('follow_ups_count');

        return [
            'total' => $total,
            'gender' => collect(EnquiryOptions::for('gender'))
                ->mapWithKeys(fn (string $label, string $gender): array => [$label => $genders->get($gender, 0)])
                ->all(),
            'sources' => $countBy('source_promotion')
                ->mapWithKeys(fn (int $count, string $source): array => [EnquiryOptions::label('source_promotion', $source) ?? 'Unknown' => $count])
                ->sortDesc()
                ->all(),
            'conversions' => [
                'open' => $statuses->get('open', 0),
                'converted' => $statuses->get('converted', 0),
                'lost' => $statuses->get('lost', 0),
                'rate' => $total > 0 ? round($statuses->get('converted', 0) / $total * 100, 1) : 0.0,
            ],
            'follow_ups' => collect(self::FOLLOW_UP_BANDS)
                ->map(fn (array $band): int => $followUpCounts->filter(fn (int|string $count): bool => $this->inBand((int) $count, $band))->count())
                ->all(),
            'locations' => $countBy('city')
                ->mapToGroups(fn (int $count, string $city): array => [trim($city) === '' ? 'Not specified' : ucwords(strtolower(trim($city))) => $count])
                ->map(fn (Collection $counts): int => $counts->sum())
                ->sortDesc()
                ->take(10)
                ->all(),
        ];
    }

    /**
     * Average enquiries per month, over the last 12 months or since the first enquiry if later.
     */
    private function averagePerMonth(): int
    {
        $first = $this->query()->min('enquiry_date');

        if ($first === null) {
            return 0;
        }

        $start = Carbon::parse($first)->startOfMonth()->max(today()->subMonthsNoOverflow(11)->startOfMonth());
        $months = (int) $start->diffInMonths(today()->startOfMonth()) + 1;

        return (int) round($this->query()->whereDate('enquiry_date', '>=', $start)->count() / $months);
    }

    /**
     * @param  array{0: int, 1: ?int}  $band
     */
    private function inBand(int $value, array $band): bool
    {
        return $value >= $band[0] && ($band[1] === null || $value <= $band[1]);
    }

    /**
     * @return Builder<Enquiry>
     */
    private function query(): Builder
    {
        return Enquiry::query()->active()->whereIn('branch_id', $this->branchIds);
    }
}
