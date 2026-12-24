<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\MemberCheckIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Check(In/Out): the front desk finds a member and marks their attendance.
 */
class CheckInController extends Controller
{
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();
        $filters = $request->validate([
            'search_by' => ['nullable', Rule::in(array_keys(MemberCheckIn::SEARCH_BY))],
            'search_query' => ['nullable', 'string', 'max:120'],
        ]);
        $searchBy = $filters['search_by'] ?? 'mobile';
        $members = MemberCheckIn::find($branchContext->inScope()->pluck('id')->all(), $searchBy, $filters['search_query'] ?? '');

        return view('gym.check-ins.index', [
            'searchBy' => $searchBy,
            'search' => $filters['search_query'] ?? '',
            'members' => $members->map(fn (Enquiry $member): array => [
                'member' => $member,
                'checked_in' => MemberCheckIn::openVisit($member) !== null,
                'running' => MemberCheckIn::hasRunningMembership($member),
            ]),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    public function store(Request $request, BranchContext $branchContext, Enquiry $member): RedirectResponse
    {
        abort_unless($branchContext->inScope()->contains('id', $member->branch_id) && $member->deactivated_at === null, 404);
        $data = $request->validate(['action' => ['required', Rule::in(['in', 'out'])]]);

        $result = MemberCheckIn::record($member, $branchContext->selected() ?? $member->branch, $data['action'], $request->user());

        return $result['ok']
            ? back()->with('status', $result['message'])
            : back()->withErrors(['check_in' => $result['message']]);
    }
}
