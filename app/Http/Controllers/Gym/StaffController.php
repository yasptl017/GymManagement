<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveStaffRequest;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffController extends Controller
{
    /**
     * Disk the profile pictures are kept on; they are served through the photo route, never publicly.
     */
    private const string PHOTO_DISK = 'local';

    /**
     * List the gym's staff accounts in the selected branch.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $status = $request->query('status') === 'inactive' ? 'inactive' : 'active';
        $search = trim((string) $request->query('search'));
        $scoped = $this->scoped($branchContext);

        $staff = (clone $scoped)
            ->with('user:id,name,email')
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

        return view('gym.staff.index', [
            'staff' => $staff,
            'checkedIn' => StaffAttendance::query()->inGym()->whereIn('user_id', $staff->pluck('user_id'))->pluck('checked_in_at', 'user_id'),
            'status' => $status,
            'search' => $search,
            'counts' => [
                'active' => (clone $scoped)->active()->count(),
                'inactive' => (clone $scoped)->deactivated()->count(),
            ],
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Show the Add Staff Account form.
     */
    public function create(BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        return view('gym.staff.form', [
            'member' => null,
            'profile' => null,
            'values' => [
                'country_code' => '+91',
                'country' => 'India',
                'allow_discounting' => true,
                'only_his_clients' => false,
                'auto_allocate_leads' => false,
                'pay_period' => 'month',
                'branch_ids' => array_filter([$branchContext->selected()?->id]),
                'shifts' => [],
            ],
            'branches' => $branchContext->branches(),
        ]);
    }

    /**
     * Save a new staff account that can sign in to the gym admin.
     */
    public function store(SaveStaffRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();
        $photoPath = $request->file('photo')?->store('staff-photos', self::PHOTO_DISK);

        $member = DB::transaction(function () use ($request, $gym, $photoPath): User {
            $member = new User($request->userAttributes());
            $member->forceFill(['role' => UserRole::Staff, 'gym_id' => $gym->id])->save();

            $profile = $member->staffProfile()->make($request->profileAttributes());
            $profile->photo_path = $photoPath ?: null;
            $profile->save();
            $profile->branches()->sync($request->validated('branch_ids'));

            return $member;
        });

        $message = "{$member->name} added as a staff account.";

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.staff.index')->with('status', $message);
        }

        return redirect()->route('gym.staff.create')->with('status', $message.' You can add the next staff account.');
    }

    /**
     * The staff member's details and attendance.
     */
    public function show(Request $request, User $staff, BranchContext $branchContext): View
    {
        $profile = $this->profileFor($staff, $branchContext);
        $missedOnly = $request->query('attendance') === 'missed';

        return view('gym.staff.show', [
            'member' => $staff,
            'profile' => $profile,
            'openAttendance' => $staff->staffAttendances()->inGym()->first(),
            'attendances' => $staff->staffAttendances()->with('branch:id,name')
                ->when($missedOnly, fn (Builder $query) => $query->missedCheckOut())
                ->paginate(20)->withQueryString(),
            'missedCheckOuts' => $staff->staffAttendances()->missedCheckOut()->count(),
            'missedOnly' => $missedOnly,
        ]);
    }

    /**
     * Show the Edit Staff Account form.
     */
    public function edit(User $staff, BranchContext $branchContext): View
    {
        $profile = $this->profileFor($staff, $branchContext);

        return view('gym.staff.form', [
            'member' => $staff,
            'profile' => $profile,
            'values' => [
                ...$profile->only([
                    'first_name', 'last_name', 'country_code', 'mobile', 'emergency_phone', 'gender', 'employee_type', 'designation',
                    'allow_discounting', 'only_his_clients', 'auto_allocate_leads', 'pay_period', 'deduct_absent',
                    'street1', 'street2', 'city', 'state', 'country', 'pincode',
                ]),
                'email' => $staff->email,
                'date_of_birth' => $profile->date_of_birth?->toDateString(),
                'basic_pay' => (float) $profile->basic_pay > 0 ? $profile->basic_pay : null,
                'late_penalty' => (float) $profile->late_penalty > 0 ? $profile->late_penalty : null,
                'branch_ids' => $profile->branches->modelKeys(),
                'shifts' => collect($profile->working_hours ?? [])->map(fn (array $dayShifts): array => array_values($dayShifts))->all(),
            ],
            'branches' => $branchContext->branches(),
        ]);
    }

    /**
     * Save changes to a staff account; the password only changes when a new one is entered.
     */
    public function update(SaveStaffRequest $request, User $staff, BranchContext $branchContext): RedirectResponse
    {
        $profile = $this->profileFor($staff, $branchContext);
        $oldPhoto = $profile->photo_path;
        $newPhoto = $request->file('photo')?->store('staff-photos', self::PHOTO_DISK);

        DB::transaction(function () use ($request, $staff, $profile, $newPhoto, $branchContext): void {
            $staff->update($request->userAttributes());
            $profile->fill($request->profileAttributes());

            if ($newPhoto) {
                $profile->photo_path = $newPhoto;
            }

            $profile->save();

            // Keep assignments to branches this user cannot manage; replace only the ones they can.
            $manageable = $branchContext->branches()->pluck('id')->all();
            $kept = array_diff($profile->branches()->pluck('branches.id')->all(), $manageable);
            $profile->branches()->sync([...$kept, ...$request->validated('branch_ids')]);
        });

        if ($newPhoto && $oldPhoto) {
            Storage::disk(self::PHOTO_DISK)->delete($oldPhoto);
        }

        return redirect()->route('gym.staff.show', $staff)->with('status', 'Staff account updated.');
    }

    /**
     * Serve the staff member's profile picture to the gym's own team.
     */
    public function photo(User $staff, BranchContext $branchContext): StreamedResponse
    {
        $path = $this->profileFor($staff, $branchContext)->photo_path;

        abort_unless($path && Storage::disk(self::PHOTO_DISK)->exists($path), 404);

        return Storage::disk(self::PHOTO_DISK)->response($path, headers: ['Cache-Control' => 'private, max-age=86400']);
    }

    /**
     * Staff profiles of the gym assigned to a branch in scope.
     *
     * @return Builder<StaffProfile>
     */
    private function scoped(BranchContext $branchContext): Builder
    {
        $gym = $branchContext->gymOrFail();

        return StaffProfile::query()
            ->whereHas('user', fn (Builder $query) => $query->where('gym_id', $gym->id)->where('role', UserRole::Staff))
            ->whereHas('branches', fn (Builder $query) => $query->whereIn('branches.id', $branchContext->inScope()->pluck('id')->all()));
    }

    /**
     * The staff profile, or a 404 when they are not a staff account of this gym the user can see.
     */
    private function profileFor(User $staff, BranchContext $branchContext): StaffProfile
    {
        $gym = $branchContext->gymOrFail();

        abort_unless($staff->gym_id === $gym->id && $staff->hasRole(UserRole::Staff), 404);

        $profile = $staff->staffProfile()->with('branches:id,name')->first();

        abort_if($profile === null, 404);
        abort_unless($profile->branches->pluck('id')->intersect($branchContext->branches()->pluck('id')->all())->isNotEmpty(), 404);

        return $profile;
    }
}
