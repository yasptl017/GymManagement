<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Support\BranchContext;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffBulkActionController extends Controller
{
    /**
     * Check in, check out, record a past visit for, activate or deactivate the ticked staff accounts.
     */
    public function __invoke(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();

        $validated = $request->validate([
            'action' => ['required', Rule::in(['check_in', 'check_out', 'add_time', 'activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'checked_in_at' => ['exclude_unless:action,add_time', 'required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
            'checked_out_at' => ['exclude_unless:action,add_time', 'required', 'date_format:Y-m-d\TH:i', 'after:checked_in_at', 'before_or_equal:now'],
        ], [
            'ids.required' => 'Select at least one staff account first.',
            'checked_in_at.required' => 'Enter the check in date and time.',
            'checked_out_at.required' => 'Enter the check out date and time.',
            'checked_out_at.after' => 'The check out time must be after the check in time.',
            'checked_in_at.before_or_equal' => 'The check in time cannot be in the future.',
            'checked_out_at.before_or_equal' => 'The check out time cannot be in the future.',
        ]);

        $branchIds = $branchContext->branches()->pluck('id')->all();

        // Only ever touch staff of this gym who work at a branch the user can manage.
        $profiles = StaffProfile::query()
            ->with('branches:id')
            ->whereHas('user', fn (Builder $query) => $query->where('gym_id', $gym->id)->where('role', UserRole::Staff))
            ->whereHas('branches', fn (Builder $query) => $query->whereIn('branches.id', $branchIds))
            ->whereIn('user_id', $validated['ids'])
            ->when($request->user()->hasRole(UserRole::Staff), fn (Builder $query) => $query
                ->where('user_id', '!=', $request->user()->id)->where('employee_type', '!=', 'gym_owner'))
            ->get();

        $recordedBy = $request->user()->id;
        $branchId = fn (StaffProfile $profile): int => $branchContext->selected()?->id
            ?? $profile->branches->pluck('id')->intersect($branchIds)->first();

        [$count, $verb] = match ($validated['action']) {
            'activate' => [$this->setActive($profiles->whereNotNull('deactivated_at'), true), 'activated'],
            'deactivate' => [$this->setActive($profiles->whereNull('deactivated_at'), false), 'deactivated'],
            'check_in' => [$this->checkIn($profiles, $recordedBy, $branchId), 'checked in'],
            'check_out' => [$this->checkOut($profiles), 'checked out'],
            'add_time' => [$this->addTime($profiles, $recordedBy, $branchId, $validated['checked_in_at'], $validated['checked_out_at']), 'given the added time'],
        };

        $message = $count.' staff '.Str::plural('account', $count).' '.$verb.'.';

        if ($count < $profiles->count()) {
            $message .= match ($validated['action']) {
                'check_in' => ' Staff already in the gym or deactivated were skipped.',
                'check_out' => ' Staff who were not checked in were skipped.',
                'add_time' => ' Deactivated staff were skipped.',
                default => '',
            };
        }

        return back()->with('status', $message);
    }

    /**
     * @param  Collection<int, StaffProfile>  $profiles
     */
    private function setActive(Collection $profiles, bool $active): int
    {
        return StaffProfile::query()->whereKey($profiles->modelKeys())->update(['deactivated_at' => $active ? null : now()]);
    }

    /**
     * Start a visit for each active staff member who is not already in the gym.
     *
     * @param  Collection<int, StaffProfile>  $profiles
     * @param  callable(StaffProfile): int  $branchId
     */
    private function checkIn(Collection $profiles, int $recordedBy, callable $branchId): int
    {
        $alreadyIn = StaffAttendance::query()->inGym()->whereIn('user_id', $profiles->pluck('user_id'))->pluck('user_id');

        $toCheckIn = $profiles
            ->filter(fn (StaffProfile $profile): bool => $profile->isActive())
            ->reject(fn (StaffProfile $profile): bool => $alreadyIn->contains($profile->user_id));

        DB::transaction(function () use ($toCheckIn, $recordedBy, $branchId): void {
            foreach ($toCheckIn as $profile) {
                $this->record($profile, $branchId($profile), $recordedBy, now(), null);
            }
        });

        return $toCheckIn->count();
    }

    /**
     * End every open visit of the staff members.
     *
     * @param  Collection<int, StaffProfile>  $profiles
     */
    private function checkOut(Collection $profiles): int
    {
        $open = StaffAttendance::query()->open()->whereIn('user_id', $profiles->pluck('user_id'));
        $count = (clone $open)->distinct()->count('user_id');

        $open->update(['checked_out_at' => now()]);

        return $count;
    }

    /**
     * Record a finished visit for each active staff member, e.g. when they forgot to check in.
     *
     * @param  Collection<int, StaffProfile>  $profiles
     * @param  callable(StaffProfile): int  $branchId
     */
    private function addTime(Collection $profiles, int $recordedBy, callable $branchId, string $checkedInAt, string $checkedOutAt): int
    {
        $active = $profiles->filter(fn (StaffProfile $profile): bool => $profile->isActive());

        DB::transaction(function () use ($active, $recordedBy, $branchId, $checkedInAt, $checkedOutAt): void {
            foreach ($active as $profile) {
                $this->record($profile, $branchId($profile), $recordedBy, Carbon::parse($checkedInAt), Carbon::parse($checkedOutAt));
            }
        });

        return $active->count();
    }

    private function record(StaffProfile $profile, int $branchId, int $recordedBy, CarbonInterface $checkedInAt, ?CarbonInterface $checkedOutAt): void
    {
        $attendance = new StaffAttendance(['checked_in_at' => $checkedInAt, 'checked_out_at' => $checkedOutAt]);
        $attendance->forceFill(['user_id' => $profile->user_id, 'branch_id' => $branchId, 'recorded_by' => $recordedBy])->save();
    }
}
