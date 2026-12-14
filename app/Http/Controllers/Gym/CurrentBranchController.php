<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CurrentBranchController extends Controller
{
    /**
     * Switch the branch the gym admin is working in. An empty value selects all branches.
     */
    public function update(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('gym_id', $gym->id)],
        ]);

        $branch = isset($validated['branch_id'])
            ? $branchContext->branches()->firstWhere('id', $validated['branch_id'])
            : null;

        $branchContext->select($branch);

        return back()->with('status', $branch === null ? 'Showing all branches.' : "Switched to {$branch->name}.");
    }
}
