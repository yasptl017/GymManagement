<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreComboOfferRequest;
use App\Models\ComboOffer;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ComboOfferController extends Controller
{
    /**
     * List the gym's combo offers, newest first.
     */
    public function index(BranchContext $branchContext): View
    {
        $comboOffers = $branchContext->gymOrFail()
            ->comboOffers()
            ->with(['membershipPlans', 'creator:id,name'])
            ->latest()
            ->latest('id')
            ->paginate(25);

        return view('gym.combo-offers.index', ['comboOffers' => $comboOffers]);
    }

    /**
     * Show the Create Combo Offer form with the plans to choose from.
     */
    public function create(BranchContext $branchContext): View
    {
        $gym = $branchContext->gymOrFail();

        return view('gym.combo-offers.create', [
            'gym' => $gym,
            'plans' => $gym->membershipPlans()->with('creator:id,name')->orderBy('app_sequence')->orderBy('name')->get(),
        ]);
    }

    /**
     * Save a new combo offer for the gym.
     */
    public function store(StoreComboOfferRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $comboOffer = DB::transaction(function () use ($request, $branchContext): ComboOffer {
            $comboOffer = $branchContext->gymOrFail()->comboOffers()->make(['name' => $request->validated('name')]);
            $comboOffer->created_by = $request->user()->id;
            $comboOffer->save();

            $comboOffer->membershipPlans()->sync($request->membershipPlanIds());

            return $comboOffer;
        });

        return redirect()->route('gym.combo-offers.index')->with('status', "{$comboOffer->name} combo offer saved.");
    }
}
