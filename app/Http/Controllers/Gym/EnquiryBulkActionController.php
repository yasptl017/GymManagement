<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EnquiryBulkActionController extends Controller
{
    /**
     * Apply an action to the enquiries ticked in the list.
     */
    public function __invoke(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'action' => ['required', Rule::in(['mark_tapped', 'deactivate', 'reactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one enquiry first.',
        ]);

        // Only ever touch enquiries from the owner's own branches.
        $enquiries = Enquiry::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->whereKey($validated['ids']);

        $count = match ($validated['action']) {
            'mark_tapped' => $enquiries->update(['followup_stage' => 'tapped']),
            'deactivate' => $enquiries->active()->update(['deactivated_at' => now()]),
            'reactivate' => $enquiries->deactivated()->update(['deactivated_at' => null]),
        };

        $verb = match ($validated['action']) {
            'mark_tapped' => 'marked as tapped',
            'deactivate' => 'deactivated',
            'reactivate' => 'reactivated',
        };

        return back()->with('status', $count.' '.Str::plural('enquiry', $count).' '.$verb.'.');
    }
}
