<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Resolves the signed-in gym owner's gym and the branch they are currently working in.
 *
 * Bound as a scoped service, so the queries run at most once per request.
 */
class BranchContext
{
    public const string SESSION_KEY = 'gym.current_branch_id';

    private ?Gym $gym = null;

    /**
     * @var Collection<int, Branch>|null
     */
    private ?Collection $branches = null;

    /**
     * @var Collection<int, User>|null
     */
    private ?Collection $employees = null;

    /**
     * @var Collection<int, Branch>|null
     */
    private ?Collection $loginTargets = null;

    private bool $loginBranchResolved = false;

    private ?Branch $loginBranch = null;

    public function __construct(private Request $request) {}

    /**
     * The gym owned by the signed-in user.
     */
    public function gym(): ?Gym
    {
        $user = $this->request->user();

        return $this->gym ??= $user?->hasRole(UserRole::Staff) ? $user->employer : $user?->gym;
    }

    /**
     * The signed-in user's gym, aborting when they have not set one up.
     */
    public function gymOrFail(): Gym
    {
        return $this->gym() ?? abort(403, 'No gym is linked to your account yet.');
    }

    /**
     * The branches of the signed-in user's gym they may work in, ordered by name: all of them for the owner,
     * only the assigned ones for a staff account.
     *
     * @return Collection<int, Branch>
     */
    public function branches(): Collection
    {
        if ($this->branches !== null) {
            return $this->branches;
        }

        $query = $this->gym()?->branches()->orderBy('name');

        if ($query !== null && $this->request->user()?->hasRole(UserRole::Staff)) {
            $query->whereKey(app(StaffAccess::class)->branchIds());
        }

        return $this->branches = $query?->get() ?? collect();
    }

    /**
     * Branches that are switched to by signing in again with another account, by name: private branches
     * set up from this gym (and the parent gym's branches, seen from a private branch), and branches
     * that ask for their own login on every switch.
     *
     * @return Collection<int, Branch>
     */
    public function loginTargets(): Collection
    {
        if ($this->loginTargets !== null) {
            return $this->loginTargets;
        }

        $gym = $this->gym();
        $user = $this->request->user();

        if ($gym === null || $user === null) {
            return $this->loginTargets = collect();
        }

        $ownIds = $this->branches()->pluck('id');
        $isGatedBranchLogin = $gym->branches()->where('login_on_switch', true)->where('login_user_id', $user->id)->exists();

        $sameGym = $gym->branches()
            ->when(
                $isGatedBranchLogin,
                fn ($query) => $query->whereKeyNot($ownIds),
                fn ($query) => $query->where('login_on_switch', true)->whereNotNull('login_user_id')->where('login_user_id', '!=', $user->id),
            )->get();
        $linkedGyms = Gym::query()->where('parent_gym_id', $gym->id)->pluck('id')
            ->when($gym->parent_gym_id !== null, fn (Collection $ids) => $ids->push($gym->parent_gym_id));
        $linked = Branch::query()->whereIn('gym_id', $linkedGyms)->get();

        return $this->loginTargets = $sameGym->merge($linked)->load('loginUser:id,email')->sortBy('name')->values();
    }

    /**
     * The branch when the signed-in user is that branch's own login (a staff account made for it alone).
     * Such a login runs its branch like an owner, keeping its plans, coupons and messaging to itself.
     */
    public function loginBranch(): ?Branch
    {
        if ($this->loginBranchResolved) {
            return $this->loginBranch;
        }

        $this->loginBranchResolved = true;
        $user = $this->request->user();

        if (! $user?->hasRole(UserRole::Staff)) {
            return null;
        }

        return $this->loginBranch = $this->branches()->firstWhere('login_user_id', $user->id);
    }

    /**
     * Whether the user may add branches: not a branch login, and not inside a private branch.
     */
    public function canAddBranches(): bool
    {
        $gym = $this->gym();

        return $gym !== null && $gym->parent_gym_id === null && $this->loginBranch() === null;
    }

    /**
     * The most branches the gym's running software plan allows, counting its private branches; null for no limit.
     */
    public function branchLimit(): ?int
    {
        return $this->gym()?->currentPlatformSubscription?->max_branches;
    }

    /**
     * Whether the gym already has as many branches as its software plan allows.
     */
    public function branchLimitReached(): bool
    {
        $gym = $this->gym();
        $limit = $this->branchLimit();

        if ($gym === null || $limit === null) {
            return false;
        }

        $branches = Branch::query()->where('gym_id', $gym->id)->orWhereIn('gym_id', $gym->privateBranchGyms()->select('id'))->count();

        return $branches >= $limit;
    }

    /**
     * Limit a query of plans, coupons or combo offers to those the user's branches may use:
     * the gym-wide ones (no branch) and those kept for one of the branches.
     *
     * @template TQuery of Builder<Model>|QueryBuilder|Relation<Model, Model, mixed>
     *
     * @param  TQuery  $query
     * @param  Collection<int, int>|null  $branchIds
     * @return TQuery
     */
    public function availableIn(Builder|QueryBuilder|Relation $query, ?Collection $branchIds = null): Builder|QueryBuilder|Relation
    {
        $ids = ($branchIds ?? $this->branches()->pluck('id'))->all();

        return $query->where(fn ($query) => $query->whereNull('branch_id')->orWhereIn('branch_id', $ids));
    }

    /**
     * Limit a query of plans, coupons or combo offers to those the user may change: a branch login
     * leaves the gym-wide ones to the main owner.
     *
     * @template TQuery of Builder<Model>|Relation<Model, Model, mixed>
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public function editableIn(Builder|Relation $query): Builder|Relation
    {
        return $this->availableIn($query)->when($this->loginBranch() !== null, fn ($query) => $query->whereNotNull('branch_id'));
    }

    /**
     * Stop with a 404 unless the user may change the plan, coupon or combo offer: a branch login only
     * its own branch's, everyone else any of the gym's.
     */
    public function ensureEditable(Model $record): void
    {
        abort_unless($record->getAttribute('gym_id') === $this->gymOrFail()->id, 404);
        $branchId = $record->getAttribute('branch_id');

        if ($branchId === null) {
            abort_if($this->loginBranch() !== null, 403, 'This is shared by all branches; only the main owner can change it.');

            return;
        }

        abort_unless($this->branches()->contains('id', $branchId), 404);
    }

    /**
     * The branch a new or edited plan, coupon or combo offer is kept for: always the login's own branch
     * for a branch login, otherwise the branch chosen on the form (none for every branch).
     */
    public function branchIdFor(Request $request, ?Model $record = null): ?int
    {
        if ($login = $this->loginBranch()) {
            return $login->id;
        }

        if (! $request->has('available_branch_id')) {
            return $record?->getAttribute('branch_id');
        }

        $request->validate(['available_branch_id' => ['nullable', 'integer', Rule::in($this->branches()->pluck('id')->all())]], [], ['available_branch_id' => 'branch']);

        return $request->filled('available_branch_id') ? $request->integer('available_branch_id') : null;
    }

    /**
     * The account to sign in with for a branch reached by logging in again, when it has one of its own.
     */
    public function loginEmailFor(Branch $branch): ?string
    {
        return $branch->loginUser?->email;
    }

    /**
     * Stop with a 404 unless the client belongs to one of the branches the user works with.
     */
    public function ensureClient(Enquiry $client): void
    {
        abort_unless($this->branches()->contains('id', $client->branch_id), 404);
    }

    /**
     * Everyone who works for the gym: the signed-in user first, then trainers and staff by name. Deactivated trainers are
     * left out, and a staff login only sees the people of the branches it can reach.
     *
     * @return Collection<int, User>
     */
    public function employees(): Collection
    {
        if ($this->employees !== null) {
            return $this->employees;
        }

        $gym = $this->gym();

        if ($gym === null) {
            return $this->employees = collect();
        }

        $staffOnly = $this->request->user()?->hasRole(UserRole::Staff) ?? false;
        $branchIds = $this->branches()->pluck('id');

        return $this->employees = collect([$this->request->user()])
            ->merge($gym->staff()->whereDoesntHave('trainerProfile', fn ($query) => $query->deactivated())
                ->whereDoesntHave('staffProfile', fn ($query) => $query->whereNotNull('deactivated_at'))
                ->when($staffOnly, fn ($query) => $query->where(fn ($query) => $query
                    ->whereHas('staffProfile', fn ($profiles) => $profiles->whereHas('branches', fn ($branches) => $branches->whereIn('branches.id', $branchIds)))
                    ->orWhereHas('trainerProfile', fn ($profiles) => $profiles->atBranches($branchIds))))
                ->orderBy('name')->get())
            ->unique('id')
            ->values();
    }

    /**
     * The gym's trainers, by name.
     *
     * @return Collection<int, User>
     */
    public function trainers(): Collection
    {
        return $this->employees()
            ->filter(fn (User $user): bool => $user->hasRole(UserRole::Trainer))
            ->values();
    }

    /**
     * The selected branch, or null when viewing all branches.
     */
    public function selected(): ?Branch
    {
        $branchId = $this->request->session()->get(self::SESSION_KEY);

        return $branchId === null ? null : $this->branches()->firstWhere('id', $branchId);
    }

    /**
     * Whether choosing the branch signs the user out so they can sign in with that branch's login.
     */
    public function needsLoginFor(Branch $branch): bool
    {
        return $this->loginTargets()->contains('id', $branch->id);
    }

    /**
     * The branches the current view should cover: the selected one, or all of them.
     *
     * @return Collection<int, Branch>
     */
    public function inScope(): Collection
    {
        $selected = $this->selected();

        return $selected === null ? $this->branches() : collect([$selected]);
    }

    /**
     * Switch to the given branch, or to all branches when null.
     */
    public function select(?Branch $branch): void
    {
        if ($branch === null) {
            $this->request->session()->forget(self::SESSION_KEY);

            return;
        }

        $this->request->session()->put(self::SESSION_KEY, $branch->id);
    }
}
