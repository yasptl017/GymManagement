<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\Enquiry;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Add a member to a challenge, optionally in one of its teams, or take them out of it.
 */
class MemberChallengeController extends Controller
{
    public function store(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $data = $request->validate(['challenge_id' => ['required', 'integer'], 'team_id' => ['nullable', 'integer']]);

        $challenge = $this->challenge((int) $data['challenge_id'], $context);
        $teamId = null;
        if (! empty($data['team_id'])) {
            $teamId = CatalogItem::query()->ofKind('challenge-teams')->where('parent_id', $challenge->id)->whereKey($data['team_id'])->value('id')
                ?? throw ValidationException::withMessages(['team_id' => 'Choose a team of this challenge.']);
        }

        $member->challenges()->syncWithoutDetaching([$challenge->id => ['team_id' => $teamId, 'added_by' => $request->user()->id]]);

        return redirect()->route('gym.members.show', [$member, 'tab' => 'challenges'])->with('status', "{$member->customer_first_name} added to {$challenge->name}.");
    }

    public function destroy(Enquiry $member, CatalogItem $challenge, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $member->challenges()->detach($this->challenge($challenge->id, $context)->id);

        return redirect()->route('gym.members.show', [$member, 'tab' => 'challenges'])->with('status', "{$member->customer_first_name} removed from {$challenge->name}.");
    }

    /**
     * An active challenge of the gym, or a general one.
     */
    private function challenge(int $id, BranchContext $context): CatalogItem
    {
        return CatalogItem::query()->ofKind('challenges')
            ->where(fn ($query) => $query->whereNull('branch_id')->orWhereIn('branch_id', $context->gymOrFail()->branches()->pluck('id')))
            ->findOr($id, fn () => throw ValidationException::withMessages(['challenge_id' => 'Choose one of your challenges.']));
    }
}
