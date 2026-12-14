<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\EnquiryFollowUp;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FollowUpBulkDeleteController extends Controller
{
    /**
     * Delete the follow-ups ticked on the dashboard.
     */
    public function __invoke(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one follow up first.',
        ]);

        // Only ever touch follow-ups from the owner's own branches.
        $count = EnquiryFollowUp::query()
            ->inBranches($branchContext->branches()->pluck('id'))
            ->whereKey($validated['ids'])
            ->delete();

        return back()->with('status', $count.' '.Str::plural('follow up', $count).' deleted.');
    }
}
