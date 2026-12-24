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
            'action' => ['required', Rule::in(['mark_tapped', 'deactivate', 'reactivate', 'delete'])],
            'subject' => ['nullable', Rule::in(['enquiry', 'member', 'client'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one '.(in_array($request->input('subject'), ['member', 'client'], true) ? $request->input('subject') : 'enquiry').' first.',
        ]);

        // Only ever touch enquiries from the owner's own branches.
        $enquiries = Enquiry::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->whereKey($validated['ids']);

        $count = match ($validated['action']) {
            'mark_tapped' => $enquiries->update(['followup_stage' => 'tapped']),
            'deactivate' => $enquiries->active()->update(['deactivated_at' => now()]),
            'reactivate' => $enquiries->deactivated()->update(['deactivated_at' => null]),
            'delete' => $enquiries->delete(),
        };

        $verb = match ($validated['action']) {
            'mark_tapped' => 'marked as tapped',
            'deactivate' => 'deactivated',
            'reactivate' => 'reactivated',
            'delete' => 'deleted',
        };

        $subject = $validated['subject'] ?? 'enquiry';

        return back()->with('status', $count.' '.Str::plural($subject, $count).' '.$verb.'.');
    }
}
