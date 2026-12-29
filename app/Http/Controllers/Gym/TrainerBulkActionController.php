<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Subscription;
use App\Models\TrainerAttendance;
use App\Models\TrainerProfile;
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

class TrainerBulkActionController extends Controller
{
    /**
     * Check in, check out, record a past visit for, activate, deactivate, star or migrate the ticked trainers.
     */
    public function __invoke(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();

        $validated = $request->validate([
            'action' => ['required', Rule::in(['check_in', 'check_out', 'add_time', 'activate', 'deactivate', 'star', 'unstar', 'delete_migrate', 'copy', 'import'])],
            'copy_branches' => ['exclude_unless:action,copy', 'required', 'array', 'min:1'],
            'copy_branches.*' => ['integer', Rule::in($branchContext->branches()->pluck('id')->all())],
            'migrate_to' => ['exclude_unless:action,delete_migrate', 'required', 'integer', Rule::in($request->input('action') === 'delete_migrate' ? $branchContext->trainers()->pluck('id')->all() : [])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'checked_in_at' => ['exclude_unless:action,add_time', 'required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
            'checked_out_at' => ['exclude_unless:action,add_time', 'required', 'date_format:Y-m-d\TH:i', 'after:checked_in_at', 'before_or_equal:now'],
        ], [
            'ids.required' => 'Select at least one trainer first.',
            'migrate_to.required' => 'Choose the trainer who takes over.',
            'copy_branches.required' => 'Choose at least one branch to copy the trainers to.',
            'checked_in_at.required' => 'Enter the check in date and time.',
            'checked_out_at.required' => 'Enter the check out date and time.',
            'checked_out_at.after' => 'The check out time must be after the check in time.',
            'checked_in_at.before_or_equal' => 'The check in time cannot be in the future.',
            'checked_out_at.before_or_equal' => 'The check out time cannot be in the future.',
        ]);

        // Only ever touch trainers of the gym's branches this login can reach.
        $profiles = TrainerProfile::query()
            ->whereHas('user', fn (Builder $query) => $query->where('gym_id', $gym->id)->where('role', UserRole::Trainer))
            ->atBranches($branchContext->branches()->pluck('id'))
            ->whereIn('user_id', $validated['ids'])
            ->get();

        $recordedBy = $request->user()->id;
        $importTo = $branchContext->selected();
        abort_if($validated['action'] === 'import' && $importTo === null, 422, 'Select the branch to import the trainers into.');

        [$count, $verb] = match ($validated['action']) {
            'activate' => [$this->setActive($profiles->whereNotNull('deactivated_at'), true), 'activated'],
            'deactivate' => [$this->setActive($profiles->whereNull('deactivated_at'), false), 'deactivated'],
            'check_in' => [$this->checkIn($profiles, $recordedBy), 'checked in'],
            'check_out' => [$this->checkOut($profiles), 'checked out'],
            'add_time' => [$this->addTime($profiles, $recordedBy, $validated['checked_in_at'], $validated['checked_out_at']), 'given the added time'],
            'star' => [TrainerProfile::query()->whereKey($profiles->modelKeys())->update(['is_star' => true]), 'marked as star trainers'],
            'unstar' => [TrainerProfile::query()->whereKey($profiles->modelKeys())->update(['is_star' => false]), 'no longer star trainers'],
            'copy' => [$this->share($profiles, $validated['copy_branches']), 'copied to the chosen branches'],
            'import' => [$this->share($profiles, [$importTo->id]), 'imported to '.$importTo->name],
            'delete_migrate' => [$this->migrate($profiles->reject(fn (TrainerProfile $profile): bool => $profile->user_id === (int) $validated['migrate_to']), (int) $validated['migrate_to']), 'removed and their clients, batches, programs and plans moved over'],
        };

        $message = $count.' '.Str::plural('trainer', $count).' '.$verb.'.';

        if ($count < $profiles->count()) {
            $message .= match ($validated['action']) {
                'check_in' => ' Trainers already in the gym or deactivated were skipped.',
                'check_out' => ' Trainers who were not checked in were skipped.',
                'add_time' => ' Deactivated trainers were skipped.',
                default => '',
            };
        }

        return back()->with('status', $message);
    }

    /**
     * Let the trainers work at more branches as well as their own (Copy Trainer(s) To Branch, Import Trainer).
     *
     * @param  Collection<int, TrainerProfile>  $profiles
     * @param  list<int|string>  $branchIds
     */
    private function share(Collection $profiles, array $branchIds): int
    {
        $count = 0;
        DB::transaction(function () use ($profiles, $branchIds, &$count): void {
            foreach ($profiles as $profile) {
                $added = $profile->sharedBranches()->syncWithoutDetaching(collect($branchIds)->map(fn ($id): int => (int) $id)->reject(fn (int $id): bool => $id === $profile->branch_id)->all())['attached'];
                $count += $added === [] ? 0 : 1;
            }
        });

        return $count;
    }

    /**
     * @param  Collection<int, TrainerProfile>  $profiles
     */
    private function setActive(Collection $profiles, bool $active): int
    {
        return TrainerProfile::query()
            ->whereKey($profiles->modelKeys())
            ->update(['deactivated_at' => $active ? null : now()]);
    }

    /**
     * Hand the trainers' members, batches, programs, plans and subscriptions to another trainer,
     * then take them off the list and the app. Their attendance and payroll history stay.
     *
     * @param  Collection<int, TrainerProfile>  $profiles
     */
    private function migrate(Collection $profiles, int $targetId): int
    {
        $ids = $profiles->pluck('user_id')->all();
        if ($ids === []) {
            return 0;
        }

        DB::transaction(function () use ($ids, $targetId, $profiles): void {
            Enquiry::query()->whereIn('assigned_trainer_id', $ids)->update(['assigned_trainer_id' => $targetId]);
            foreach (['batch_trainer' => ['batch_id', 'user_id'], 'program_trainer' => ['program_id', 'user_id'], 'membership_plan_trainer' => ['membership_plan_id', 'trainer_id']] as $table => [$owner, $person]) {
                $owners = DB::table($table)->whereIn($person, $ids)->pluck($owner)->unique();
                $taken = DB::table($table)->where($person, $targetId)->whereIn($owner, $owners)->pluck($owner);
                DB::table($table)->insert($owners->diff($taken)->map(fn (int $id): array => [$owner => $id, $person => $targetId])->values()->all());
                DB::table($table)->whereIn($person, $ids)->delete();
            }
            Subscription::query()->whereIn('branch_id', $profiles->pluck('branch_id')->unique())->whereIn('account_data->trainer_id', $ids)->get()
                ->each(function (Subscription $subscription) use ($targetId): void {
                    $subscription->account_data = array_replace($subscription->account_data ?? [], ['trainer_id' => $targetId]);
                    $subscription->save();
                });
            TrainerProfile::query()->whereKey($profiles->modelKeys())->update(['deactivated_at' => now(), 'show_in_app' => false, 'is_star' => false]);
        });

        return count($ids);
    }

    /**
     * Start a visit for each active trainer who is not already in the gym.
     *
     * @param  Collection<int, TrainerProfile>  $profiles
     */
    private function checkIn(Collection $profiles, int $recordedBy): int
    {
        $alreadyIn = TrainerAttendance::query()->inGym()->whereIn('user_id', $profiles->pluck('user_id'))->pluck('user_id');

        $toCheckIn = $profiles
            ->filter(fn (TrainerProfile $profile): bool => $profile->isActive())
            ->reject(fn (TrainerProfile $profile): bool => $alreadyIn->contains($profile->user_id));

        DB::transaction(function () use ($toCheckIn, $recordedBy): void {
            foreach ($toCheckIn as $profile) {
                $this->record($profile, $recordedBy, now(), null);
            }
        });

        return $toCheckIn->count();
    }

    /**
     * End every open visit of the trainers.
     *
     * @param  Collection<int, TrainerProfile>  $profiles
     */
    private function checkOut(Collection $profiles): int
    {
        $open = TrainerAttendance::query()->open()->whereIn('user_id', $profiles->pluck('user_id'));
        $count = (clone $open)->distinct()->count('user_id');

        $open->update(['checked_out_at' => now()]);

        return $count;
    }

    /**
     * Record a finished visit for each active trainer, e.g. when they forgot to check in.
     *
     * @param  Collection<int, TrainerProfile>  $profiles
     */
    private function addTime(Collection $profiles, int $recordedBy, string $checkedInAt, string $checkedOutAt): int
    {
        $active = $profiles->filter(fn (TrainerProfile $profile): bool => $profile->isActive());

        DB::transaction(function () use ($active, $recordedBy, $checkedInAt, $checkedOutAt): void {
            foreach ($active as $profile) {
                $this->record($profile, $recordedBy, Carbon::parse($checkedInAt), Carbon::parse($checkedOutAt));
            }
        });

        return $active->count();
    }

    private function record(TrainerProfile $profile, int $recordedBy, CarbonInterface $checkedInAt, ?CarbonInterface $checkedOutAt): void
    {
        $attendance = new TrainerAttendance([
            'branch_id' => $profile->branch_id,
            'recorded_by' => $recordedBy,
            'checked_in_at' => $checkedInAt,
            'checked_out_at' => $checkedOutAt,
        ]);
        $attendance->user_id = $profile->user_id;
        $attendance->save();
    }
}
