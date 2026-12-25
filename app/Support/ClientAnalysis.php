<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\MemberAttendance;
use App\Models\Subscription;
use App\Models\TrainerProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Client figures of the analysis pages: gym traffic, members, enquiry stages and personal training.
 */
class ClientAnalysis
{
    /** @var array<string, string> Part of the day => label, by check-in hour. */
    public const array DAYPARTS = ['morning' => 'Morning', 'afternoon' => 'Afternoon', 'evening' => 'Evening', 'late_night' => 'Late Night'];

    /** @var array<string, list<string|null>> Enquiry stage group => follow-up stages in it. */
    public const array STAGE_GROUPS = [
        'followup' => [null, 'tapped', 'untapped', 'call_not_connected'],
        'trial' => EnquiryOptions::TRIAL_STAGES,
        'expected' => ['waiting_confirmation', 'payment_received'],
    ];

    /** Days without a check-in after which a live member counts as inactive. */
    public const int REGULAR_DAYS = 7;

    /**
     * @param  list<int>  $branchIds
     * @param  array{gender?: ?string, age?: ?string, level?: int|string|null}  $filters
     */
    public function __construct(private readonly array $branchIds, private readonly array $filters = []) {}

    /**
     * Check-ins with who made them.
     *
     * @return Collection<int, object{enquiry_id: int, checked_in_at: string, checked_out_at: ?string, gender: ?string, date_of_birth: ?string, fitness_level: ?int}>
     */
    public function visits(Carbon $from, Carbon $to): Collection
    {
        return MemberAttendance::query()
            ->join('enquiries', 'enquiries.id', '=', 'member_attendances.enquiry_id')
            ->whereIn('member_attendances.branch_id', $this->branchIds)
            ->whereBetween('member_attendances.checked_in_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->tap(fn (Builder $query) => $this->clientFilters($query))
            ->toBase()
            ->get(['member_attendances.enquiry_id', 'member_attendances.checked_in_at', 'member_attendances.checked_out_at', 'enquiries.gender', 'enquiries.date_of_birth', 'enquiries.fitness_level']);
    }

    /**
     * The Traffic Analysis page: who is in now, the last 30 days and one week by weekday.
     *
     * @return array<string, mixed>
     */
    public function traffic(Carbon $weekStart, int $capacity): array
    {
        $present = $this->visits(today(), today())->whereNull('checked_out_at');
        $from = today()->subDays(29);
        $visits = $this->visits($from, today());
        $week = $this->visits($weekStart, $weekStart->copy()->addDays(6));
        $demographics = new Demographics($visits);
        $byDate = $visits->countBy(fn (object $visit): string => Carbon::parse($visit->checked_in_at)->toDateString());

        return [
            'present' => ['total' => $present->count(), ...(new Demographics($present))->genders()],
            'rate' => $capacity > 0 ? round($present->count() / $capacity * 100, 1) : null,
            'capacity' => $capacity,
            'total' => $visits->count(),
            'unique' => $visits->unique('enquiry_id')->count(),
            'average' => $visits->unique('enquiry_id')->count() > 0 ? round($visits->count() / $visits->unique('enquiry_id')->count(), 1) : 0,
            'per_day' => round($visits->count() / 30, 1),
            'genders' => $demographics->genders(),
            'dayparts' => collect(self::DAYPARTS)->mapWithKeys(fn (string $label, string $part): array => [
                $label => $visits->filter(fn (object $visit): bool => self::daypart(Carbon::parse($visit->checked_in_at)) === $part)->count(),
            ])->all(),
            'daily' => collect(range(0, 29))->map(function (int $offset) use ($from, $byDate): array {
                $day = $from->copy()->addDays($offset);

                return ['label' => $day->format('d'), 'title' => $day->format('D, d M Y'), 'value' => (int) $byDate->get($day->toDateString(), 0)];
            })->all(),
            'ages' => $demographics->ageGroups(),
            'levels' => $demographics->levels(),
            'week' => collect(range(0, 6))->mapWithKeys(function (int $offset) use ($weekStart, $week): array {
                $day = $weekStart->copy()->addDays($offset);
                $visits = $week->filter(fn (object $visit): bool => Carbon::parse($visit->checked_in_at)->isSameDay($day));
                $genders = (new Demographics($visits))->genders();

                return [$day->format('l') => [
                    'date' => $day->toDateString(),
                    'total' => $visits->count(),
                    ...$genders,
                    'unspecified' => $visits->count() - array_sum($genders),
                ]];
            })->all(),
        ];
    }

    /**
     * The part of the day a check-in falls in.
     */
    public static function daypart(Carbon $time): string
    {
        return match (true) {
            $time->hour >= 5 && $time->hour < 12 => 'morning',
            $time->hour >= 12 && $time->hour < 17 => 'afternoon',
            $time->hour >= 17 && $time->hour < 21 => 'evening',
            default => 'late_night',
        };
    }

    /**
     * Members with their membership dates and last check-in.
     *
     * @return Collection<int, object{id: int, gender: ?string, date_of_birth: ?string, fitness_level: ?int, first_start: ?string, last_end: ?string, last_visit: ?string, live: bool}>
     */
    public function members(): Collection
    {
        $members = Enquiry::query()->members()->active()->whereIn('branch_id', $this->branchIds)
            ->tap(fn (Builder $query) => $this->clientFilters($query))
            ->toBase()
            ->get(['id', 'gender', 'date_of_birth', 'fitness_level']);
        $ids = $members->pluck('id');
        $subscriptions = Subscription::query()->whereIn('enquiry_id', $ids)->whereNull('archived_at')->whereNull('cancelled_at')
            ->toBase()->get(['enquiry_id', 'start_date', 'end_date'])->groupBy('enquiry_id');
        $lastVisits = MemberAttendance::query()->whereIn('enquiry_id', $ids)->groupBy('enquiry_id')
            ->selectRaw('enquiry_id, max(checked_in_at) as last_visit')->toBase()->pluck('last_visit', 'enquiry_id');

        return $members->map(function (object $member) use ($subscriptions, $lastVisits): object {
            $plans = $subscriptions->get($member->id, collect());
            $member->first_start = $plans->min(fn (object $plan): string => Carbon::parse($plan->start_date)->toDateString());
            $member->last_end = $plans->max(fn (object $plan): string => Carbon::parse($plan->end_date)->toDateString());
            $member->live = $plans->contains(fn (object $plan): bool => Carbon::parse($plan->start_date)->startOfDay()->lte(today()) && Carbon::parse($plan->end_date)->endOfDay()->gte(today()));
            $member->plans = $plans->map(fn (object $plan): array => [Carbon::parse($plan->start_date)->toDateString(), Carbon::parse($plan->end_date)->toDateString()])->all();
            $member->last_visit = $lastVisits->get($member->id);

            return $member;
        });
    }

    /**
     * The Members Analysis page.
     *
     * @return array<string, mixed>
     */
    public function memberFigures(int $year): array
    {
        $members = $this->members();
        $live = $members->where('live', true);
        $bounced = $members->where('live', false)->filter(fn (object $member): bool => $member->last_end !== null && $member->last_end < today()->toDateString());
        $daysGone = fn (object $member): int => (int) Carbon::parse($member->last_end)->diffInDays(today());
        $split = fn (Collection $rows): array => ['total' => $rows->count(), ...(new Demographics($rows))->genders()];
        $regularSince = today()->subDays(self::REGULAR_DAYS)->toDateString();

        return [
            'members' => $split($members),
            'live' => $split($live),
            'bounced' => [
                '0-7 Days' => $bounced->filter(fn (object $member): bool => $daysGone($member) <= 7)->count(),
                '0-15 Days' => $bounced->filter(fn (object $member): bool => $daysGone($member) <= 15)->count(),
                '0-30 Days' => $bounced->filter(fn (object $member): bool => $daysGone($member) <= 30)->count(),
                '> 30 Days' => $bounced->filter(fn (object $member): bool => $daysGone($member) > 30)->count(),
            ],
            'new' => $members->filter(fn (object $member): bool => $member->first_start !== null && $member->first_start >= today()->subDays(30)->toDateString())->count(),
            'status' => [
                'Active Members' => $split($live->filter(fn (object $member): bool => $member->last_visit !== null && Carbon::parse($member->last_visit)->toDateString() >= $regularSince)),
                'Inactive Members' => $split($live->filter(fn (object $member): bool => $member->last_visit !== null && Carbon::parse($member->last_visit)->toDateString() < $regularSince)),
                'Never Checked In' => $split($live->whereNull('last_visit')),
            ],
            'genders' => (new Demographics($live))->genders(),
            'ages' => (new Demographics($live))->ageGroups(),
            'levels' => (new Demographics($live))->levels(),
            'monthly' => collect(range(1, 12))->mapWithKeys(function (int $month) use ($year, $members): array {
                $start = Carbon::create($year, $month)->toDateString();
                $end = Carbon::create($year, $month)->endOfMonth()->toDateString();

                return [$month => [
                    'new' => $members->filter(fn (object $member): bool => $member->first_start !== null && $member->first_start >= $start && $member->first_start <= $end)->count(),
                    'active' => $members->filter(fn (object $member): bool => collect($member->plans)->contains(fn (array $plan): bool => $plan[0] <= $end && $plan[1] >= $start))->count(),
                ]];
            })->all(),
        ];
    }

    /**
     * The Enquiry FollowUp Stage Analysis page: open enquiries by follow-up stage.
     *
     * @return array<string, mixed>
     */
    public function stageFigures(): array
    {
        $enquiries = Enquiry::query()->prospects()->active()->where('status', 'open')->whereIn('branch_id', $this->branchIds)
            ->tap(fn (Builder $query) => $this->clientFilters($query))
            ->toBase()
            ->get(['id', 'gender', 'date_of_birth', 'fitness_level', 'followup_stage', 'enquiry_date']);
        $split = fn (Collection $rows): array => ['total' => $rows->count(), ...(new Demographics($rows))->genders()];
        $stage = fn (string $group): Collection => $enquiries->filter(fn (object $enquiry): bool => in_array($enquiry->followup_stage, self::STAGE_GROUPS[$group], true));
        $demographics = new Demographics($enquiries);

        return [
            'stages' => [
                'Enquiry' => $split($enquiries),
                'Under Followup Stage' => $split($stage('followup')),
                'Under Trial Stage' => $split($stage('trial')),
                'Under Expected Stage' => $split($stage('expected')),
                'New Enquiries (Last 30 Days)' => $split($enquiries->filter(fn (object $enquiry): bool => Carbon::parse($enquiry->enquiry_date)->gte(today()->subDays(30)))),
            ],
            'genders' => $demographics->genders(),
            'ages' => $demographics->ageGroups(),
            'levels' => $demographics->levels(),
        ];
    }

    /**
     * The PT Analysis page: personal training subscriptions, bounced PT members and trainers.
     *
     * @param  Collection<int, array<string, mixed>>  $subscriptions  All subscriptions from MoneyAnalysis.
     * @param  Collection<int, string>  $names
     * @return array<string, mixed>
     */
    public static function ptFigures(Collection $subscriptions, ?int $trainerId, Collection $names, int $gymId): array
    {
        $pt = $subscriptions->where('pt', true)->where('trial', false)
            ->when($trainerId, fn (Collection $rows) => $rows->where('trainer_id', $trainerId));
        $active = fn (Collection $rows): Collection => $rows->where('status', '!=', 'inactive');
        $inactive = fn (Collection $rows): Collection => $rows->where('status', 'inactive');
        $bounced = $pt->groupBy('enquiry_id')
            ->reject(fn (Collection $plans): bool => $plans->contains(fn (array $plan): bool => $plan['status'] !== 'inactive'))
            ->map(fn (Collection $plans): int => (int) Carbon::parse($plans->max('end_date'))->diffInDays(today(), false))
            ->filter(fn (int $days): bool => $days >= 0);
        $genders = fn (Collection $rows): array => collect(EnquiryOptions::for('gender'))
            ->mapWithKeys(fn (string $label, string $gender): array => [$label => $rows->where('gender', $gender)->count()])->all();
        $deactivated = TrainerProfile::query()->whereHas('user', fn (Builder $user) => $user->where('gym_id', $gymId))->whereNotNull('deactivated_at')->pluck('user_id')->all();
        $trainers = fn (bool $deactivatedOnes): array => $pt->groupBy(fn (array $row): string => (string) ($row['trainer_id'] ?? ''))
            ->filter(fn (Collection $rows, string $id): bool => $id !== '' && in_array((int) $id, $deactivated, true) === $deactivatedOnes)
            ->mapWithKeys(fn (Collection $rows, string $id): array => [($names->get((int) $id) ?? 'Former trainer') => [
                'total' => $rows->count(), 'active' => $active($rows)->count(), 'inactive' => $inactive($rows)->count(),
            ]])->sortKeys()->all();

        return [
            'total' => $pt->count(),
            'active' => $active($pt)->count(),
            'inactive' => $inactive($pt)->count(),
            'bounced' => [
                '0-15 Days' => $bounced->filter(fn (int $days): bool => $days <= 15)->count(),
                '15-30 Days' => $bounced->filter(fn (int $days): bool => $days > 15 && $days <= 30)->count(),
                '30-60 Days' => $bounced->filter(fn (int $days): bool => $days > 30 && $days <= 60)->count(),
                '60-90 Days' => $bounced->filter(fn (int $days): bool => $days > 60 && $days <= 90)->count(),
                '> 90 Days' => $bounced->filter(fn (int $days): bool => $days > 90)->count(),
            ],
            'new' => $pt->where('renewal', false)->filter(fn (array $row): bool => $row['start_date'] >= today()->subDays(30)->toDateString())->count(),
            'genders' => ['Total' => $genders($pt), 'Active' => $genders($active($pt)), 'Inactive' => $genders($inactive($pt))],
            'trainers' => $trainers(false),
            'deactivated' => $trainers(true),
            'unassigned' => $pt->whereNull('trainer_id')->count(),
        ];
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     */
    private function clientFilters(Builder $query): void
    {
        if (! empty($this->filters['gender'])) {
            $query->where('enquiries.gender', $this->filters['gender']);
        }

        if (! empty($this->filters['level'])) {
            $query->where('enquiries.fitness_level', (int) $this->filters['level']);
        }

        if (! empty($this->filters['age'])) {
            [$lower, $upper] = array_map('intval', explode('-', $this->filters['age']));
            $query->whereBetween('enquiries.date_of_birth', [today()->subYears($upper + 1)->addDay()->toDateString(), today()->subYears($lower)->toDateString()]);
        }
    }
}
