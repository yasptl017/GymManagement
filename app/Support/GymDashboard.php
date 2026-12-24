<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Batch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\EnquiryFollowUp;
use App\Models\MemberAttendance;
use App\Models\Subscription;
use App\Models\TrainerAttendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything the gym dashboard shows, for the branches in scope.
 */
class GymDashboard
{
    /**
     * Date ranges of the follow-up and appointment filters, with their day offsets from today.
     *
     * @var array<string, array{0: string, 1: int, 2: int}>
     */
    public const array RANGES = [
        'today' => ['Today', 0, 0],
        'last_3' => ['Last 3 Days', -3, 0],
        'next_3' => ['Next 3 Days', 0, 3],
        'next_7' => ['Next 7 Days', 0, 7],
        'next_15' => ['Next 15 Days', 0, 15],
        'custom' => ['Custom', 0, 0],
    ];

    /**
     * Date ranges of Today's Batches.
     *
     * @var array<string, array{0: string, 1: int, 2: int}>
     */
    public const array BATCH_RANGES = [
        'today' => ['Today', 0, 0],
        'last_3' => ['Last 3 Days', -3, 0],
        'last_7' => ['Last 7 Days', -7, 0],
        'last_15' => ['Last 15 Days', -15, 0],
        'last_month' => ['Last Month', -30, 0],
        'custom' => ['Custom', 0, 0],
    ];

    /**
     * Follow-up types counted as renewals and as balance payments in Expected Payments.
     *
     * @var list<string>
     */
    public const array RENEWAL_TYPES = ['membership_renewal', 'pt_renewal'];

    public const string BALANCE_TYPE = 'balance_due';

    /**
     * How many rows each dashboard list shows before "See all".
     */
    public const int LIST_LIMIT = 10;

    /** @var list<int> */
    private readonly array $branchIds;

    public function __construct(private readonly BranchContext $branchContext)
    {
        $this->branchIds = $branchContext->inScope()->pluck('id')->all();
    }

    /**
     * The from and to dates of a range preset; a custom range uses the dates given.
     *
     * @param  array<string, array{0: string, 1: int, 2: int}>  $ranges
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function range(array $ranges, string $range, ?string $from, ?string $to): array
    {
        if ($range === 'custom') {
            $start = $from ? Carbon::parse($from) : today();

            return [$start, $to ? Carbon::parse($to) : $start->copy()];
        }

        [, $before, $after] = $ranges[$range] ?? $ranges['today'];

        return [today()->addDays($before), today()->addDays($after)];
    }

    /**
     * The summary cards: collections, balance, subscriptions, enquiries, members and check-ins.
     *
     * @return array<string, float|int>
     */
    public function cards(): array
    {
        $figures = new GymFigures($this->branchIds);
        $personalTraining = fn (Builder $plan) => $plan->whereJsonContains('categories', MembershipPlanOptions::PersonalTrainingCategory);
        $subscriptions = fn (bool $pt) => $figures->openSubscriptions()->when(
            $pt,
            fn (Builder $query) => $query->whereHas('membershipPlan', $personalTraining),
            fn (Builder $query) => $query->whereDoesntHave('membershipPlan', $personalTraining),
        );

        return [
            'today_collection' => (float) $figures->collected(today(), today())->sum(),
            'month_collection' => (float) $figures->collected(today()->startOfMonth(), today())->sum(),
            'year_collection' => (float) $figures->collected(today()->startOfYear(), today())->sum(),
            'balance' => (float) $figures->balanceDue()->sum(),
            'active_subscriptions' => $subscriptions(false)->active()->count(),
            'expired_subscriptions' => $subscriptions(false)->expired()->count(),
            'open_enquiries' => $figures->openEnquiries()->sum(),
            'active_members' => $this->members()->whereHas('subscriptions', fn (Builder $query) => $query->whereNull('cancelled_at')->whereNull('archived_at')->active())->count(),
            'present_check_ins' => $this->presentVisits()->count(),
            'active_pt_subscriptions' => $subscriptions(true)->active()->count(),
            'expired_pt_subscriptions' => $subscriptions(true)->expired()->count(),
        ];
    }

    /**
     * Members inside the gym now whose membership is expired, about to expire or has a balance:
     * the same rules as the Client Attendance "present check-ins" filters these counts link to.
     *
     * @return array{expired: int, about_to_expire: int, balance_due: int}
     */
    public function presentAnalysis(): array
    {
        $present = fn (callable $subscription): int => $this->members()
            ->whereHas('attendances', fn (Builder $visit) => $this->openVisits($visit))
            ->whereHas('subscriptions', fn (Builder $query) => $subscription($query->whereIn('branch_id', $this->branchContext->branches()->pluck('id'))))
            ->count();

        return [
            'expired' => $present(fn (Builder $query) => $query->expired()),
            'about_to_expire' => $present(fn (Builder $query) => $query->aboutToExpire()),
            'balance_due' => $present(fn (Builder $query) => $query->whereColumn('total_price', '>', 'paid_amount')),
        ];
    }

    /**
     * Current traffic: who is checked in now, by gender, against the branches' capacity.
     *
     * @return array{present: int, capacity: int, rate: ?float, men: int, women: int, other: int, unspecified: int}
     */
    public function traffic(): array
    {
        $genders = $this->presentVisits()
            ->join('enquiries', 'enquiries.id', '=', 'member_attendances.enquiry_id')
            ->selectRaw('enquiries.gender AS gender, COUNT(*) AS total')
            ->groupBy('enquiries.gender')
            ->toBase()
            ->pluck('total', 'gender')
            ->map(fn (mixed $total): int => (int) $total);
        $present = $genders->sum();
        $capacity = (int) $this->branchContext->inScope()->sum(fn ($branch): int => (int) ($branch->profile['capacity'] ?? 0));

        return [
            'present' => $present,
            'capacity' => $capacity,
            'rate' => $capacity > 0 ? round($present / $capacity * 100, 1) : null,
            'men' => $genders['male'] ?? 0,
            'women' => $genders['female'] ?? 0,
            'other' => $genders['other'] ?? 0,
            'unspecified' => $present - ($genders['male'] ?? 0) - ($genders['female'] ?? 0) - ($genders['other'] ?? 0),
        ];
    }

    /**
     * Follow-ups expecting a payment in the range, with the totals by kind.
     *
     * @return array{followUps: Collection<int, EnquiryFollowUp>, count: int, total: float, renewals: float, balance: float, new: float}
     */
    public function expectedPayments(Carbon $from, Carbon $to, ?int $staffId, ?string $type): array
    {
        $query = $this->outstandingFollowUps($staffId)
            ->where('expected_amount', '>', 0)
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $this->between($query, 'expected_date', $from, $to))
                ->orWhere(fn (Builder $query) => $this->between($query->whereNull('expected_date'), 'next_followup_date', $from, $to)))
            ->when($type, fn (Builder $query, string $type) => $query->where('type', $type));

        $sums = (clone $query)->toBase()
            ->selectRaw('COUNT(*) AS count, COALESCE(SUM(expected_amount), 0) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN type IN (?, ?) THEN expected_amount ELSE 0 END), 0) AS renewals', self::RENEWAL_TYPES)
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN expected_amount ELSE 0 END), 0) AS balance', [self::BALANCE_TYPE])
            ->first();

        return [
            'followUps' => $query->with(['enquiry', 'assignee', 'creator'])->orderByRaw('COALESCE(expected_date, next_followup_date)')->orderBy('id')->limit(self::LIST_LIMIT)->get(),
            'count' => (int) $sums->count,
            'total' => (float) $sums->total,
            'renewals' => (float) $sums->renewals,
            'balance' => (float) $sums->balance,
            'new' => (float) $sums->total - (float) $sums->renewals - (float) $sums->balance,
        ];
    }

    /**
     * Follow-ups due in the range.
     *
     * @return array{followUps: Collection<int, EnquiryFollowUp>, count: int}
     */
    public function followUps(Carbon $from, Carbon $to, ?int $staffId, ?string $type, ?string $convertibility): array
    {
        $query = $this->outstandingFollowUps($staffId)
            ->where(fn (Builder $query) => $this->between($query, 'next_followup_date', $from, $to))
            ->when($type, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($convertibility, fn (Builder $query, string $value) => $query->where('convertibility', $value));

        return [
            'count' => (clone $query)->count(),
            'followUps' => $query->with(['enquiry', 'assignee', 'creator'])->orderBy('next_followup_date')->orderBy('id')->limit(self::LIST_LIMIT)->get(),
        ];
    }

    /**
     * Appointments in the range.
     *
     * @return array{appointments: Collection<int, Appointment>, count: int}
     */
    public function appointments(Carbon $from, Carbon $to, ?int $staffId, ?string $status, ?string $purpose): array
    {
        $query = Appointment::query()
            ->whereIn('branch_id', $this->branchIds)
            ->where(fn (Builder $query) => $this->between($query, 'appointment_date', $from, $to))
            ->when($staffId, fn (Builder $query, int $staff) => $query->where('handled_by_id', $staff))
            ->when($status, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($purpose, fn (Builder $query, string $purpose) => $query->where('purpose', $purpose));

        return [
            'count' => (clone $query)->count(),
            'appointments' => $query->with(['enquiry', 'handledBy'])->orderBy('appointment_date')->orderBy('start_time')->limit(self::LIST_LIMIT)->get(),
        ];
    }

    /**
     * Batches running in the range, with their class check-ins split by the members' membership.
     *
     * @return Collection<int, array{batch: Batch, check_ins: int, active: int, expired: int, not_assigned: int}>
     */
    public function batches(Carbon $from, Carbon $to): Collection
    {
        $batches = Batch::query()->whereIn('branch_id', $this->branchIds)->active()->with('trainers:id,name')->orderBy('start_time')->get()
            ->filter(function (Batch $batch) use ($from, $to): bool {
                for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
                    if ($batch->runsOn($day)) {
                        return true;
                    }
                }

                return false;
            });

        $checkIns = ClassBooking::query()->kept()->whereIn('batch_id', $batches->pluck('id'))
            ->whereNotNull('checked_in_at')
            ->where(fn (Builder $query) => $this->between($query, 'class_date', $from, $to))
            ->with(['member' => fn ($query) => $query->withExists([
                'subscriptions as has_active' => fn (Builder $query) => $query->active(),
                'subscriptions as has_any',
            ])])
            ->get()
            ->groupBy('batch_id');

        return $batches->values()->map(function (Batch $batch) use ($checkIns): array {
            $bookings = $checkIns->get($batch->id, collect());

            return [
                'batch' => $batch,
                'check_ins' => $bookings->count(),
                'active' => $bookings->filter(fn (ClassBooking $booking): bool => (bool) $booking->member?->has_active)->count(),
                'expired' => $bookings->filter(fn (ClassBooking $booking): bool => $booking->member?->has_any && ! $booking->member?->has_active)->count(),
                'not_assigned' => $bookings->filter(fn (ClassBooking $booking): bool => ! $booking->member?->has_any)->count(),
            ];
        });
    }

    /**
     * Trainers checked in now.
     *
     * @return Collection<int, TrainerAttendance>
     */
    public function liveTrainers(): Collection
    {
        return TrainerAttendance::query()
            ->whereIn('branch_id', $this->branchIds)
            ->whereNull('checked_out_at')
            ->whereDate('checked_in_at', today())
            ->with('trainer:id,name')
            ->latest('checked_in_at')
            ->get()
            ->unique('user_id')
            ->values();
    }

    /**
     * The latest expired memberships that have not been renewed.
     *
     * @return Collection<int, Subscription>
     */
    public function expiredSubscriptions(): Collection
    {
        return (new GymFigures($this->branchIds))->openSubscriptions()->expired()
            ->whereHas('member', fn (Builder $query) => $query->active())
            ->with('member')
            ->latest('end_date')
            ->limit(5)
            ->get();
    }

    /**
     * Memberships ending soonest, within the expiry warning days.
     *
     * @return Collection<int, Subscription>
     */
    public function upcomingRenewals(): Collection
    {
        return (new GymFigures($this->branchIds))->openSubscriptions()->aboutToExpire()
            ->whereHas('member', fn (Builder $query) => $query->active())
            ->with('member')
            ->orderBy('end_date')
            ->limit(5)
            ->get();
    }

    /**
     * Members whose birthday is today.
     *
     * @return Collection<int, Enquiry>
     */
    public function birthdays(): Collection
    {
        return $this->members()
            ->whereNotNull('date_of_birth')
            ->get()
            ->filter(fn (Enquiry $member): bool => $member->date_of_birth->format('m-d') === today()->format('m-d'))
            ->values();
    }

    /**
     * Members who joined on this day in an earlier year.
     *
     * @return Collection<int, Enquiry>
     */
    public function anniversaries(): Collection
    {
        return $this->members()
            ->whereDate('created_at', '<', today()->startOfYear())
            ->get()
            ->filter(fn (Enquiry $member): bool => $member->created_at->format('m-d') === today()->format('m-d'))
            ->values();
    }

    /**
     * @return Builder<Enquiry>
     */
    private function members(): Builder
    {
        return Enquiry::query()->whereIn('branch_id', $this->branchIds)->members()->active();
    }

    /**
     * Latest follow-up of each client still being followed, optionally only those assigned to one staff member.
     *
     * @return Builder<EnquiryFollowUp>
     */
    private function outstandingFollowUps(?int $staffId): Builder
    {
        return EnquiryFollowUp::query()
            ->whereIn('id', EnquiryFollowUp::query()->selectRaw('max(id)')->groupBy('enquiry_id'))
            ->whereHas('enquiry', fn (Builder $query) => $query->whereIn('branch_id', $this->branchIds)->active()->whereIn('status', ['open', 'converted']))
            ->where('response', 'follow_up_again')
            ->when($staffId, fn (Builder $query, int $staff) => $query->where('assigned_to_id', $staff));
    }

    /**
     * Limit a date column to a range of days, whatever time part the column stores.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function between(Builder $query, string $column, Carbon $from, Carbon $to): Builder
    {
        return $query->whereDate($column, '>=', $from)->whereDate($column, '<=', $to);
    }

    /**
     * @return Builder<MemberAttendance>
     */
    private function presentVisits(): Builder
    {
        return $this->openVisits(MemberAttendance::query()->whereIn('member_attendances.branch_id', $this->branchIds));
    }

    /**
     * @param  Builder<MemberAttendance>  $query
     * @return Builder<MemberAttendance>
     */
    private function openVisits(Builder $query): Builder
    {
        return $query->whereNull('checked_out_at')->whereBetween('checked_in_at', [today(), now()]);
    }
}
