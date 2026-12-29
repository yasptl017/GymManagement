<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveFitnessCenterRequest;
use App\Models\Branch;
use App\Models\Gym;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\BranchLogins;
use App\Support\FitnessCenterOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FitnessCenterController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:200']]);
        $gym = $context->gymOrFail();
        $branches = $gym->branches()->whereKey($context->branches()->pluck('id'))->with('loginUser:id,email')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->paginate(20)->withQueryString();
        $privateBranches = Branch::query()->whereIn('gym_id', $gym->privateBranchGyms()->select('id'))
            ->with('loginUser:id,email')->orderBy('name')->get(['id', 'gym_id', 'name', 'city', 'login_user_id']);

        return view('gym.fitness-center.centers', compact('branches', 'privateBranches'));
    }

    public function create(BranchContext $context): View
    {
        abort_unless($context->canAddBranches(), 403, 'Only the main owner can add branches.');
        abort_if($context->branchLimitReached(), 403, "Your software plan allows {$context->branchLimit()} branches. Contact support to upgrade.");

        return view('gym.fitness-center.center-form', ['branch' => new Branch(['is_active' => true]), 'step' => 1]);
    }

    public function show(Branch $center, BranchContext $context): View
    {
        $this->authorizeCenter($center, $context);

        return view('gym.fitness-center.center-show', ['branch' => $center->load('loginUser:id,email')]);
    }

    public function edit(Request $request, Branch $center, BranchContext $context): View
    {
        $this->authorizeCenter($center, $context);
        $step = min(max($request->integer('step', 1), 1), count(FitnessCenterOptions::CENTER_STEPS));

        return view('gym.fitness-center.center-form', ['branch' => $center, 'step' => $step]);
    }

    public function store(SaveFitnessCenterRequest $request, BranchContext $context): RedirectResponse
    {
        abort_unless($context->canAddBranches(), 403, 'Only the main owner can add branches.');
        abort_if($context->branchLimitReached(), 403, "Your software plan allows {$context->branchLimit()} branches. Contact support to upgrade.");
        $gym = $context->gymOrFail();
        $access = $request->accessOptions();
        $branch = new Branch(['city' => '', 'is_active' => true]);
        $branch->gym()->associate($gym);

        if ($access !== null) {
            DB::transaction(fn () => $access['private'] ? $this->savePrivate($branch, $gym, $request, $access) : $this->saveWithLogin($branch, $request, $access));

            return redirect()->route('gym.fitness-center.centers.index')->with('status', $access['private']
                ? "{$branch->name} added as a private branch. Sign in with {$access['email']} to set it up."
                : "{$branch->name} added with its own login ({$access['email']}).");
        }

        $this->save($branch, $request);

        if ($request->wantsNextStep()) {
            return redirect()->route('gym.fitness-center.centers.edit', ['center' => $branch, 'step' => 2])->with('status', 'Fitness center added.');
        }

        return redirect()->route('gym.fitness-center.centers.index')->with('status', 'Fitness center added.');
    }

    public function update(SaveFitnessCenterRequest $request, Branch $center, BranchContext $context): RedirectResponse
    {
        $this->authorizeCenter($center, $context);
        $this->save($center, $request);
        $step = $request->step();

        if (! $request->wantsNextStep()) {
            return redirect()->route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => $step])->with('status', 'Fitness center saved.');
        }

        if ($step === count(FitnessCenterOptions::CENTER_STEPS)) {
            return redirect()->route('gym.fitness-center.centers.show', $center)->with('status', 'Fitness center saved.');
        }

        return redirect()->route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => $step + 1])->with('status', 'Fitness center saved.');
    }

    /**
     * Activate or deactivate the selected centers of the current gym.
     */
    public function bulk(Request $request, BranchContext $context): RedirectResponse
    {
        $gym = $context->gymOrFail();
        $data = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('branches', 'id')->where('gym_id', $gym->id)],
        ]);
        $count = $gym->branches()->whereKey($context->branches()->pluck('id')->intersect($data['ids']))->update(['is_active' => $data['action'] === 'activate']);

        return back()->with('status', $count.' fitness '.str('center')->plural($count).' '.($data['action'] === 'activate' ? 'activated' : 'deactivated').'.');
    }

    /**
     * Save a private branch: it runs as a gym of its own, owned by the new login, so neither it nor the
     * gym it was set up from can see the other's members, accounts, staff or settings.
     *
     * @param  array{private: bool, login_on_switch: bool, name: string, email: string, password: string}  $access
     */
    private function savePrivate(Branch $branch, Gym $parent, SaveFitnessCenterRequest $request, array $access): void
    {
        $owner = new User(['name' => $access['name'], 'email' => $access['email'], 'password' => $access['password']]);
        $owner->forceFill(['role' => UserRole::GymOwner])->save();

        $gym = new Gym(['name' => $request->validated('name'), 'email' => $request->validated('email'), 'phone' => $request->validated('phone')]);
        $gym->forceFill(['owner_id' => $owner->id, 'parent_gym_id' => $parent->id])->save();

        $branch->gym()->associate($gym);
        $branch->forceFill(['login_user_id' => $owner->id, 'login_on_switch' => true]);
        $this->save($branch, $request);
    }

    /**
     * Save a branch with an owner-level staff login that works at this branch only.
     *
     * @param  array{private: bool, login_on_switch: bool, name: string, email: string, password: string}  $access
     */
    private function saveWithLogin(Branch $branch, SaveFitnessCenterRequest $request, array $access): void
    {
        $this->save($branch, $request);
        BranchLogins::create($branch, $access, $access['login_on_switch']);
    }

    private function authorizeCenter(Branch $center, BranchContext $context): void
    {
        abort_unless($context->branches()->contains('id', $center->id), 404);
    }

    private function save(Branch $branch, SaveFitnessCenterRequest $request): void
    {
        $branch->fill($request->branchAttributes());
        $branch->profile = array_replace($branch->profile ?? [], $request->profileAttributes());
        $branch->save();
    }
}
