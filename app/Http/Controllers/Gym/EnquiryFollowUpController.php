<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreFollowUpRequest;
use App\Models\Enquiry;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EnquiryFollowUpController extends Controller
{
    /**
     * Show an enquiry's follow-up history, with a form to log the next one.
     */
    public function index(Request $request, Enquiry $enquiry, BranchContext $branchContext): View
    {
        Gate::authorize('manage', $enquiry);

        $enquiry->load(['branch', 'clientRep', 'assignedTrainer']);

        return view('gym.enquiries.follow-ups', [
            'enquiry' => $enquiry,
            'followUps' => $enquiry->followUps()->with(['assignee', 'creator'])->latest()->latest('id')->get(),
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
            'currentUserId' => $request->user()->id,
        ]);
    }

    /**
     * Log a follow-up and update the enquiry's status to match its outcome.
     */
    public function store(StoreFollowUpRequest $request, Enquiry $enquiry): RedirectResponse
    {
        DB::transaction(function () use ($request, $enquiry): void {
            $followUp = $enquiry->followUps()->make($request->followUpAttributes());
            $followUp->created_by = $request->user()->id;
            $followUp->save();

            $enquiry->status = $request->resultingStatus();
            $enquiry->save();
        });

        return back()->with('status', "Follow up added for {$enquiry->customer_name}.");
    }
}
