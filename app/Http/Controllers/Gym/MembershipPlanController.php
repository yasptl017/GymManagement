<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreMembershipPlanRequest;
use App\Models\MembershipPlan;
use App\Support\BranchContext;
use App\Support\MembershipPlanOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MembershipPlanController extends Controller
{
    /**
     * List the gym's membership plans in their app order.
     */
    public function index(BranchContext $branchContext): View
    {
        $plans = $branchContext->gymOrFail()
            ->membershipPlans()
            ->with('trainers:id,name')
            ->orderBy('app_sequence')
            ->orderBy('name')
            ->paginate(25);

        return view('gym.membership-plans.index', ['plans' => $plans]);
    }

    /**
     * Show the Add Membership Plan form.
     */
    public function create(BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        return view('gym.membership-plans.create', [
            'values' => [
                'show_in_app' => '0',
                'restrict_buy_in_app' => '0',
                'allow_class_booking_in_app' => '0',
                'disable_messages_and_follow_ups' => '0',
                'terms_and_conditions' => MembershipPlanOptions::DEFAULT_TERMS,
                'tenure_unit' => 'month',
                'session_count' => 0,
                'app_sequence' => 0,
            ],
            'trainers' => $branchContext->trainers(),
        ]);
    }

    /**
     * Save a new membership plan for the gym.
     */
    public function store(StoreMembershipPlanRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $imagePath = $request->file('image')?->store('membership-plans', 'public');

        $plan = DB::transaction(function () use ($request, $branchContext, $imagePath): MembershipPlan {
            $plan = $branchContext->gymOrFail()->membershipPlans()->make($request->planAttributes());
            $plan->created_by = $request->user()->id;
            $plan->image_path = $imagePath ?: null;
            $plan->save();

            $plan->trainers()->sync($request->trainerIds());

            return $plan;
        });

        $message = "{$plan->name} membership plan saved.";

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.membership-plans.index')->with('status', $message);
        }

        return redirect()->route('gym.membership-plans.create')->with('status', $message.' You can add the next plan.');
    }
}
