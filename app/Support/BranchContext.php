<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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
     * Stop with a 404 unless the client belongs to one of the branches the user works with.
     */
    public function ensureClient(Enquiry $client): void
    {
        abort_unless($this->branches()->contains('id', $client->branch_id), 404);
    }

    /**
     * Everyone who works for the gym: the owner first, then trainers and staff by name. Deactivated trainers are left out.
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

        return $this->employees = collect([$this->request->user()])
            ->merge($gym->staff()->whereDoesntHave('trainerProfile', fn ($query) => $query->deactivated())
                ->whereDoesntHave('staffProfile', fn ($query) => $query->whereNotNull('deactivated_at'))->orderBy('name')->get())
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
