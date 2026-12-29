<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CurrentBranchController extends Controller
{
    /**
     * Switch the branch the gym admin is working in. An empty value selects all branches.
     *
     * A branch with a login of its own (a private branch, or one set to ask for its login on every switch)
     * signs the user out and sends them to the login page instead.
     */
    public function update(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $branchContext->gymOrFail();
        $choices = $branchContext->branches()->merge($branchContext->loginTargets());

        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::in($choices->pluck('id')->all())],
        ]);

        $branch = isset($validated['branch_id']) ? $choices->firstWhere('id', $validated['branch_id']) : null;

        if ($branch !== null && $branchContext->needsLoginFor($branch)) {
            $email = $branchContext->loginEmailFor($branch);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withInput(array_filter(['email' => $email]))
                ->with('status', "Sign in with the {$branch->name} login to open this branch.");
        }

        $branchContext->select($branch);

        return back()->with('status', $branch === null ? 'Showing all branches.' : "Switched to {$branch->name}.");
    }
}
