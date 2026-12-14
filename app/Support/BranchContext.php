<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Gym;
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

    public function __construct(private Request $request) {}

    /**
     * The gym owned by the signed-in user.
     */
    public function gym(): ?Gym
    {
        return $this->gym ??= $this->request->user()?->gym;
    }

    /**
     * The signed-in user's gym, aborting when they have not set one up.
     */
    public function gymOrFail(): Gym
    {
        return $this->gym() ?? abort(403, 'No gym is linked to your account yet.');
    }

    /**
     * All branches of the signed-in user's gym, ordered by name.
     *
     * @return Collection<int, Branch>
     */
    public function branches(): Collection
    {
        return $this->branches ??= $this->gym()?->branches()->orderBy('name')->get() ?? collect();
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
