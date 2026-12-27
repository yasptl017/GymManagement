<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveTrainerRequest;
use App\Models\Enquiry;
use App\Models\TrainerAttendance;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\TrainerOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainerController extends Controller
{
    /**
     * Disk the profile pictures are kept on; they are served through the photo route, never publicly.
     */
    private const string PHOTO_DISK = 'local';

    /**
     * List the gym's trainers in the selected branch.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : '';
        $search = trim((string) $request->query('search'));
        $scoped = $this->scoped($branchContext);

        $trainers = (clone $scoped)
            ->with(['user:id,name,email', 'branch:id,name'])
            ->when($status === 'active', fn (Builder $query) => $query->active())
            ->when($status === 'inactive', fn (Builder $query) => $query->deactivated())
            ->when($search !== '', function (Builder $query) use ($search): void {
                // Every word must match a name, the mobile number or the email address.
                foreach (preg_split('/\s+/', $search) as $word) {
                    $query->where(fn (Builder $query) => $query
                        ->where('first_name', 'like', "%{$word}%")
                        ->orWhere('last_name', 'like', "%{$word}%")
                        ->orWhere('mobile', 'like', "%{$word}%")
                        ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', "%{$word}%")));
                }
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate(25)
            ->withQueryString();

        $checkedIn = TrainerAttendance::query()
            ->inGym()
            ->whereIn('user_id', $trainers->pluck('user_id'))
            ->pluck('checked_in_at', 'user_id');

        return view('gym.trainers.index', [
            'trainers' => $trainers,
            'checkedIn' => $checkedIn,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'total' => (clone $scoped)->count(),
                'active' => (clone $scoped)->active()->count(),
                'inactive' => (clone $scoped)->deactivated()->count(),
            ],
            'selectedBranch' => $branchContext->selected(),
            'copyBranches' => $branchContext->branches()->pluck('name', 'id')->all(),
            'canImport' => $branchContext->selected() !== null && $branchContext->branches()->count() > 1,
        ]);
    }

    /**
     * Show the Add Trainer form.
     */
    public function create(BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        return view('gym.trainers.form', [
            'trainer' => null,
            'profile' => null,
            'values' => [
                'branch_id' => $branchContext->selected()?->id,
                'country_code' => '+91',
                'country' => 'India',
                'service_type' => 'both',
                'show_in_app' => false,
                'permissions' => TrainerOptions::defaultPermissions(),
                'categories' => [],
                'shifts' => [],
            ],
            'branches' => $branchContext->branches(),
        ]);
    }

    /**
     * Save a new trainer with a login for the Coach App.
     */
    public function store(SaveTrainerRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();
        $photoPath = $request->file('photo')?->store('trainer-photos', self::PHOTO_DISK);

        $trainer = DB::transaction(function () use ($request, $gym, $photoPath): User {
            $trainer = new User($request->userAttributes());
            $trainer->forceFill(['role' => UserRole::Trainer, 'gym_id' => $gym->id])->save();

            $profile = $trainer->trainerProfile()->make($request->profileAttributes());
            $profile->branch_id = $request->integer('branch_id');
            $profile->photo_path = $photoPath ?: null;
            $profile->save();

            return $trainer;
        });

        $message = "{$trainer->name} added as a trainer.";

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.trainers.index')->with('status', $message);
        }

        return redirect()->route('gym.trainers.create')->with('status', $message.' You can add the next trainer.');
    }

    /**
     * The trainer's profile: details, schedule, clients and attendance.
     */
    public function show(User $trainer, BranchContext $branchContext): View
    {
        $profile = $this->profileFor($trainer, $branchContext);

        $planIds = $trainer->trainedPlans()->pluck('membership_plans.id');

        $clients = Enquiry::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->whereHas('subscriptions', fn (Builder $query) => $query
                ->whereIn('membership_plan_id', $planIds)
                ->whereDate('end_date', '>=', today()))
            ->orderBy('customer_first_name')
            ->get();

        return view('gym.trainers.show', [
            'trainer' => $trainer,
            'profile' => $profile,
            'openAttendance' => $trainer->attendances()->inGym()->first(),
            'attendances' => $trainer->attendances()->with('branch:id,name')->paginate(20),
            'missedCheckOuts' => $trainer->attendances()->missedCheckOut()->count(),
            'clients' => $clients,
        ]);
    }

    /**
     * Show the Edit Trainer form.
     */
    public function edit(User $trainer, BranchContext $branchContext): View
    {
        $profile = $this->profileFor($trainer, $branchContext);

        $shifts = collect($profile->working_hours ?? [])
            ->map(fn (array $dayShifts): array => array_values($dayShifts))
            ->all();

        return view('gym.trainers.form', [
            'trainer' => $trainer,
            'profile' => $profile,
            'values' => [
                ...$profile->only([
                    'branch_id', 'first_name', 'last_name', 'country_code', 'mobile', 'emergency_phone', 'gender',
                    'client_limit', 'show_in_app', 'service_type', 'employee_type', 'categories',
                    'street1', 'street2', 'city', 'state', 'country', 'pincode',
                ]),
                'email' => $trainer->email,
                'date_of_birth' => $profile->date_of_birth->toDateString(),
                'experience_years' => $profile->experience_years === null ? null : (string) $profile->experience_years,
                'permissions' => [...TrainerOptions::defaultPermissions(), ...$profile->app_permissions],
                'shifts' => $shifts,
            ],
            'branches' => $branchContext->branches(),
        ]);
    }

    /**
     * Save changes to a trainer; the password only changes when a new one is entered.
     */
    public function update(SaveTrainerRequest $request, User $trainer, BranchContext $branchContext): RedirectResponse
    {
        $profile = $this->profileFor($trainer, $branchContext);
        $oldPhoto = $profile->photo_path;
        $newPhoto = $request->file('photo')?->store('trainer-photos', self::PHOTO_DISK);

        DB::transaction(function () use ($request, $trainer, $profile, $newPhoto): void {
            $trainer->update($request->userAttributes());

            $profile->fill($request->profileAttributes());
            $profile->branch_id = $request->integer('branch_id');

            if ($newPhoto) {
                $profile->photo_path = $newPhoto;
            }

            $profile->save();
        });

        if ($newPhoto && $oldPhoto) {
            Storage::disk(self::PHOTO_DISK)->delete($oldPhoto);
        }

        return redirect()->route('gym.trainers.show', $trainer)->with('status', 'Trainer details updated.');
    }

    /**
     * Serve the trainer's profile picture to the gym's own staff.
     */
    public function photo(User $trainer, BranchContext $branchContext): StreamedResponse
    {
        $path = $this->profileFor($trainer, $branchContext)->photo_path;

        abort_unless($path && Storage::disk(self::PHOTO_DISK)->exists($path), 404);

        return Storage::disk(self::PHOTO_DISK)->response($path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    /**
     * Import Trainer From Another Branch: the gym's active trainers who do not work at the selected branch yet.
     */
    public function import(BranchContext $branchContext): View|RedirectResponse
    {
        $selected = $branchContext->selected();
        if ($selected === null) {
            return redirect()->route('gym.trainers.index')->withErrors(['branch' => 'Pick the branch to import trainers into first.']);
        }

        return view('gym.trainers.import', [
            'selectedBranch' => $selected,
            'trainers' => TrainerProfile::query()
                ->whereHas('user', fn (Builder $query) => $query->where('gym_id', $branchContext->gymOrFail()->id)->where('role', UserRole::Trainer))
                ->active()
                ->whereNot(fn (Builder $query) => $query->atBranches([$selected->id]))
                ->with(['user:id,name,email', 'branch:id,name'])
                ->orderBy('first_name')
                ->get(),
        ]);
    }

    /**
     * Trainer profiles of the gym, limited to the selected branch.
     *
     * @return Builder<TrainerProfile>
     */
    private function scoped(BranchContext $branchContext): Builder
    {
        $gym = $branchContext->gymOrFail();
        $selected = $branchContext->selected();

        return TrainerProfile::query()
            ->whereHas('user', fn (Builder $query) => $query->where('gym_id', $gym->id)->where('role', UserRole::Trainer))
            ->when($selected, fn (Builder $query) => $query->atBranches([$selected->id]));
    }

    /**
     * The trainer's profile, or a 404 when they are not one of this gym's trainers.
     */
    private function profileFor(User $trainer, BranchContext $branchContext): TrainerProfile
    {
        $gym = $branchContext->gymOrFail();

        abort_unless($trainer->gym_id === $gym->id && $trainer->hasRole(UserRole::Trainer), 404);

        $profile = $trainer->trainerProfile()->with('branch:id,name')->first();

        abort_if($profile === null, 404);

        return $profile;
    }
}
