<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\BranchContext;
use App\Support\DemoBranchData;
use Illuminate\View\View;

class BranchController extends Controller
{
    /**
     * List every branch of the signed-in owner's gym.
     */
    public function index(BranchContext $branchContext): View
    {
        return view('gym.branches.index', [
            'gym' => $branchContext->gymOrFail(),
            'selectedBranch' => $branchContext->selected(),
            'branches' => $branchContext->branches()->map(fn (Branch $branch): array => [
                'branch' => $branch,
                ...DemoBranchData::statsFor($branch),
            ]),
        ]);
    }
}
