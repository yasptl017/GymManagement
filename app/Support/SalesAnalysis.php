<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Sales figures of the analysis pages: conversions, the staff conversion report, lead sources and follow-ups.
 *
 * A conversion is a client's first paid membership: the earliest subscription that is neither a renewal nor a free trial.
 */
class SalesAnalysis
{
    /** @var Collection<int, array<string, mixed>>|null */
    private ?Collection $conversions = null;

    /**
     * @param  list<int>  $branchIds
     */
    public function __construct(private readonly array $branchIds, private readonly MoneyAnalysis $money) {}

    /**
     * Enquiries (deactivated ones left out) with their dates and lead status.
     *
     * @return Collection<int, object{id: int, enquiry_date: string, status: string, gender: ?string, source_promotion: string, client_rep_id: ?int}>
     */
    public function enquiries(?Carbon $from = null, ?Carbon $to = null): Collection
    {
        return Enquiry::query()->active()->whereIn('branch_id', $this->branchIds)
            ->when($from, fn (Builder $query) => $query->whereDate('enquiry_date', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('enquiry_date', '<=', $to))
            ->toBase()
            ->get(['id', 'enquiry_date', 'status', 'gender', 'source_promotion', 'client_rep_id'])
            ->map(function (object $enquiry): object {
                $enquiry->enquiry_date = Carbon::parse($enquiry->enquiry_date)->toDateString();

                return $enquiry;
            });
    }

    /**
     * Each client's first paid membership, keyed by client.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function conversions(): Collection
    {
        return $this->conversions ??= $this->money->subscriptions(null, null, ['cancelled' => false])
            ->where('renewal', false)->where('trial', false)
            ->sortBy('invoice_date')->unique('enquiry_id')->keyBy('enquiry_id');
    }

    /**
     * The Conversion Analysis page's year: enquiries and conversions per month.
     *
     * @return array<int, array<string, float|int>>
     */
    public function monthlyConversions(int $year): array
    {
        $enquiries = $this->enquiries(Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear());
        $conversions = $this->conversions()->filter(fn (array $row): bool => str_starts_with($row['invoice_date'], (string) $year));

        return collect(range(1, 12))->mapWithKeys(function (int $month) use ($year, $enquiries, $conversions): array {
            $prefix = sprintf('%d-%02d', $year, $month);
            $made = $enquiries->filter(fn (object $enquiry): bool => str_starts_with($enquiry->enquiry_date, $prefix))->count();
            $converted = $conversions->filter(fn (array $row): bool => str_starts_with($row['invoice_date'], $prefix));
            $sameMonth = $converted->filter(fn (array $row): bool => str_starts_with((string) $row['enquiry_date'], $prefix));

            return [$month => [
                'enquiries' => $made,
                'same_month' => $sameMonth->count(),
                'same_month_amount' => round($sameMonth->sum('total'), 2),
                'overall' => $converted->count(),
                'overall_amount' => round($converted->sum('total'), 2),
                'gym' => $converted->where('pt', false)->count(),
                'gym_rate' => $made > 0 ? round($converted->where('pt', false)->count() / $made * 100, 1) : 0,
                'pt' => $converted->where('pt', true)->count(),
            ]];
        })->all();
    }

    /**
     * Share of all enquiries that became members.
     */
    public function overallRatio(): float
    {
        $enquiries = $this->enquiries();

        return $enquiries->isEmpty() ? 0.0 : round($this->conversions()->only($enquiries->pluck('id')->all())->count() / $enquiries->count() * 100, 1);
    }

    /**
     * One side of the Conversion Analysis page's "This v/s That".
     *
     * @return array{total: int, male: int, female: int, sources: array<string, int>, follow_ups: array<string, int>}
     */
    public function conversionSegment(Carbon $from, Carbon $to): array
    {
        $rows = $this->conversions()->filter(fn (array $row): bool => $row['invoice_date'] >= $from->toDateString() && $row['invoice_date'] <= $to->toDateString());
        $followUps = EnquiryFollowUp::query()->whereIn('enquiry_id', $rows->keys())->groupBy('enquiry_id')
            ->selectRaw('enquiry_id, count(*) as calls')->toBase()->pluck('calls', 'enquiry_id');
        $calls = fn (int $id): int => (int) $followUps->get($id, 0);

        return [
            'total' => $rows->count(),
            'male' => $rows->where('gender', 'male')->count(),
            'female' => $rows->where('gender', 'female')->count(),
            'sources' => collect(EnquiryOptions::for('source_promotion'))
                ->mapWithKeys(fn (string $label, string $source): array => [$label => $rows->where('source', $source)->count()])->all(),
            'follow_ups' => [
                '0-1' => $rows->filter(fn (array $row): bool => $calls($row['enquiry_id']) <= 1)->count(),
                '2-5' => $rows->filter(fn (array $row): bool => $calls($row['enquiry_id']) >= 2 && $calls($row['enquiry_id']) <= 5)->count(),
                '6-10' => $rows->filter(fn (array $row): bool => $calls($row['enquiry_id']) >= 6 && $calls($row['enquiry_id']) <= 10)->count(),
                '> 10' => $rows->filter(fn (array $row): bool => $calls($row['enquiry_id']) > 10)->count(),
            ],
        ];
    }

    /**
     * The Enquiry Conversion Report: enquiries, conversions and sales per client rep.
     *
     * @param  Collection<int, string>  $names
     * @return array<string, array<string, float|int>>
     */
    public function staffConversions(Carbon $from, Carbon $to, Collection $names): array
    {
        $enquiries = $this->enquiries($from, $to);
        $sales = $this->money->subscriptions($from, $to, ['cancelled' => false])->where('trial', false);
        $conversions = $this->conversions()->filter(fn (array $row): bool => $row['invoice_date'] >= $from->toDateString() && $row['invoice_date'] <= $to->toDateString());
        $key = fn (mixed $id): string => $id === null ? '' : (string) $id;
        $reps = $enquiries->pluck('client_rep_id')->merge($sales->pluck('client_rep_id'))->map($key)->unique();

        $rows = $reps->mapWithKeys(function (string $rep) use ($enquiries, $sales, $conversions, $key, $names): array {
            $mine = $sales->filter(fn (array $row): bool => $key($row['client_rep_id']) === $rep);

            return [($rep === '' ? 'Not Assigned' : ($names->get((int) $rep) ?? 'Former staff')) => [
                'enquiries' => $enquiries->filter(fn (object $enquiry): bool => $key($enquiry->client_rep_id) === $rep)->count(),
                'conversions' => $conversions->filter(fn (array $row): bool => $key($row['client_rep_id']) === $rep)->count(),
                'units' => $mine->count(),
                'units_pt' => $mine->where('pt', true)->count(),
                'units_gym' => $mine->where('pt', false)->count(),
                'sale' => round($mine->sum('total'), 2),
                'received' => round($mine->sum('paid'), 2),
                'balance' => round($mine->sum('balance'), 2),
            ]];
        })->sortKeys();

        if ($rows->isNotEmpty()) {
            $rows->put('Total', collect(array_keys($rows->first()))->mapWithKeys(fn (string $column): array => [$column => round($rows->sum($column), 2)])->all());
        }

        return $rows->all();
    }

    /**
     * The Lead Source Analysis page: enquiries and their conversions per source of promotion.
     *
     * @return array<string, array<string, float|int>>
     */
    public function leadSources(Carbon $from, Carbon $to): array
    {
        $enquiries = $this->enquiries($from, $to);
        $conversions = $this->conversions()->only($enquiries->pluck('id')->all());

        $rows = collect(EnquiryOptions::for('source_promotion'))->mapWithKeys(function (string $label, string $source) use ($enquiries, $conversions): array {
            $mine = $enquiries->where('source_promotion', $source);
            $converted = $conversions->only($mine->pluck('id')->all());
            $spot = $converted->filter(fn (array $row): bool => $row['invoice_date'] === $row['enquiry_date']);

            return [$label => [
                'enquiries' => $mine->count(),
                'open' => $mine->where('status', 'open')->count(),
                'lost' => $mine->where('status', 'lost')->count(),
                'spot' => $spot->count(),
                'follow_up' => $converted->count() - $spot->count(),
                'conversions' => $converted->count(),
                'rate' => $mine->count() > 0 ? round($converted->count() / $mine->count() * 100, 1) : 0,
                'base' => round($converted->sum('base'), 2),
                'sale' => round($converted->sum('total'), 2),
            ]];
        });

        $total = collect(array_keys($rows->first()))->mapWithKeys(fn (string $column): array => [$column => round($rows->sum($column), 2)])->all();
        $total['rate'] = $total['enquiries'] > 0 ? round($total['conversions'] / $total['enquiries'] * 100, 1) : 0;

        return [...$rows->all(), 'Total' => $total];
    }

    /**
     * The Follow up Analysis page: calls made per day, by outcome, type and staff member.
     *
     * @param  Collection<int, string>  $names
     * @return array<string, mixed>
     */
    public function followUps(Carbon $from, Carbon $to, ?int $staffId, Collection $names): array
    {
        $calls = EnquiryFollowUp::query()
            ->whereHas('enquiry', fn (Builder $query) => $query->whereIn('branch_id', $this->branchIds))
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->when($staffId, fn (Builder $query) => $query->where('assigned_to_id', $staffId))
            ->toBase()
            ->get(['id', 'enquiry_id', 'assigned_to_id', 'type', 'response', 'created_at']);
        $latest = EnquiryFollowUp::query()->whereIn('enquiry_id', $calls->pluck('enquiry_id')->unique())
            ->groupBy('enquiry_id')->selectRaw('enquiry_id, max(id) as latest')->toBase()->pluck('latest', 'enquiry_id');
        $calls = $calls->map(function (object $call) use ($latest): object {
            $call->outcome = match (true) {
                $call->response === 'successful' => 'Successful',
                str_starts_with($call->response, 'not_interested') => 'Not Interested',
                (int) $latest->get($call->enquiry_id) !== (int) $call->id => 'Done',
                default => 'Open',
            };

            return $call;
        });
        $perDay = collect(range(0, (int) $from->diffInDays($to)))
            ->map(fn (int $offset): int => $calls->filter(fn (object $call): bool => Carbon::parse($call->created_at)->isSameDay($from->copy()->addDays($offset)))->count());
        $outcomes = fn (Collection $rows): array => collect(['Open', 'Successful', 'Not Interested', 'Done'])
            ->mapWithKeys(fn (string $outcome): array => [$outcome => $rows->where('outcome', $outcome)->count()])->put('Total', $rows->count())->all();

        return [
            'average' => round($perDay->avg() ?? 0, 1),
            'highest' => (int) $perDay->max(),
            'lowest' => (int) $perDay->min(),
            'outcomes' => $outcomes($calls),
            'types' => collect(EnquiryOptions::for('followup_type'))
                ->mapWithKeys(fn (string $label, string $type): array => [$label => $calls->where('type', $type)->count()])->all(),
            'staff' => $calls->groupBy(fn (object $call): string => (string) ($call->assigned_to_id ?? ''))
                ->mapWithKeys(fn (Collection $rows, string $id): array => [($id === '' ? 'Not Assigned' : ($names->get((int) $id) ?? 'Former staff')) => $outcomes($rows)])
                ->sortKeys()->all(),
        ];
    }
}
