<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use App\Support\DemoBranchData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    /**
     * List members of the selected branch, or of all branches.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();

        $members = DemoBranchData::membersFor($branchContext->inScope())
            ->when($search !== '', fn ($members) => $members->filter(
                fn (array $member): bool => str_contains(strtolower($member['name'].' '.$member['code']), strtolower($search))
            ))
            ->when($status !== '', fn ($members) => $members->where('status', $status))
            ->values();

        return view('gym.members.index', [
            'members' => $members,
            'search' => $search,
            'status' => $status,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }
}
