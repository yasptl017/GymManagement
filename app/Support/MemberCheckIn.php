<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\MemberAttendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Check members in and out: from the front desk Check(In/Out) page or the attendance QR code.
 */
class MemberCheckIn
{
    /**
     * What a member can be found by, as in Fitness Center Settings > Check(IN/Out) Search By.
     *
     * @var array<string, string>
     */
    public const array SEARCH_BY = ['reference' => 'Reference Number', 'mobile' => 'Mobile Number', 'email' => 'Email', 'member_code' => 'Member Code'];

    /**
     * Members of the given branches matching the search exactly.
     *
     * @param  list<int>  $branchIds
     * @return Collection<int, Enquiry>
     */
    public static function find(array $branchIds, string $searchBy, string $value, int $limit = 20): Collection
    {
        $value = trim($value);

        if ($value === '') {
            return collect();
        }

        $query = Enquiry::query()->whereIn('branch_id', $branchIds)->active()->members();

        match ($searchBy) {
            'reference' => $query->where('reference_number', $value),
            'email' => $query->whereRaw('lower(customer_email) = ?', [mb_strtolower($value)]),
            'member_code' => $query->where(fn (Builder $query) => $query->whereKey(Enquiry::idFromCode($value) ?? 0)
                ->when(Enquiry::legacyCodeFrom($value), fn (Builder $query, string $code) => $query->orWhere('legacy_code', $code))),
            default => $query->where(function (Builder $query) use ($value): void {
                $digits = substr((string) preg_replace('/\D+/', '', $value), -10);
                $query->where('mobile', $digits)->orWhere('alternate_mobile', $digits);
            }),
        };

        return $query->with(['latestSubscription', 'branch:id,name'])->orderBy('customer_first_name')->limit($limit)->get();
    }

    /**
     * The member's visit that has not been checked out yet today.
     */
    public static function openVisit(Enquiry $member): ?MemberAttendance
    {
        return $member->attendances()->whereNull('checked_out_at')->whereDate('checked_in_at', today())->latest('checked_in_at')->first();
    }

    /**
     * Check the member in at the branch, or out of their open visit.
     *
     * @return array{ok: bool, message: string}
     */
    public static function record(Enquiry $member, Branch $branch, string $action, ?User $recordedBy = null): array
    {
        return DB::transaction(function () use ($member, $branch, $action, $recordedBy): array {
            Enquiry::query()->whereKey($member->id)->lockForUpdate()->first();
            $visit = self::openVisit($member);
            $name = $member->customer_first_name;

            if ($action === 'out') {
                if ($visit === null) {
                    return ['ok' => false, 'message' => "{$name} has not checked in today."];
                }

                $visit->update(['checked_out_at' => now()]);

                return ['ok' => true, 'message' => "{$name} checked out at ".now()->format('h:i A').'.'];
            }

            if ($visit !== null) {
                return ['ok' => false, 'message' => "{$name} is already checked in since ".$visit->checked_in_at->format('h:i A').'.'];
            }

            $attendance = new MemberAttendance(['checked_in_at' => now()]);
            $attendance->enquiry_id = $member->id;
            $attendance->branch_id = $branch->id;
            $attendance->recorded_by = $recordedBy?->id;
            $attendance->source = $recordedBy !== null ? 'manual' : 'self';
            $attendance->save();

            return ['ok' => true, 'message' => "{$name} checked in at ".now()->format('h:i A').'.'];
        });
    }

    /**
     * Whether the member's latest membership is still running.
     */
    public static function hasRunningMembership(Enquiry $member): bool
    {
        $subscription = $member->latestSubscription;

        return $subscription !== null
            && $subscription->cancelled_at === null
            && $subscription->end_date !== null
            && $subscription->end_date->greaterThanOrEqualTo(today());
    }
}
