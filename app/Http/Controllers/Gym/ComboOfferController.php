<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreComboOfferRequest;
use App\Models\ComboOffer;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComboOfferController extends Controller
{
    /**
     * Combo Offer List: the gym's combo offers, newest first, searchable by name.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $search = trim($request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '');

        $comboOffers = $branchContext->availableIn($branchContext->gymOrFail()->comboOffers())
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->with(['membershipPlans', 'creator:id,name', 'branch:id,name'])
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('gym.combo-offers.index', ['comboOffers' => $comboOffers, 'search' => $search]);
    }

    /**
     * Show the Create Combo Offer form with the plans to choose from.
     */
    public function create(BranchContext $branchContext): View
    {
        $gym = $branchContext->gymOrFail();

        return view('gym.combo-offers.create', [
            'gym' => $gym,
            'plans' => $branchContext->availableIn($gym->membershipPlans())->active()->with('creator:id,name')->orderBy('app_sequence')->orderBy('name')->get(),
        ]);
    }

    /**
     * Save a new combo offer for the gym.
     */
    public function store(StoreComboOfferRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $branchId = $branchContext->branchIdFor($request);
        $comboOffer = DB::transaction(function () use ($request, $branchContext, $branchId): ComboOffer {
            $comboOffer = $branchContext->gymOrFail()->comboOffers()->make(['name' => $request->validated('name')]);
            $comboOffer->branch_id = $branchId;
            $comboOffer->created_by = $request->user()->id;
            $comboOffer->save();

            $comboOffer->membershipPlans()->sync($request->membershipPlanIds());

            return $comboOffer;
        });

        return redirect()->route('gym.combo-offers.index')->with('status', "{$comboOffer->name} combo offer saved.");
    }

    /**
     * Activate, deactivate or delete the ticked combo offers.
     */
    public function bulk(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one combo offer first.']);

        $comboOffers = $branchContext->editableIn($branchContext->gymOrFail()->comboOffers())->whereKey($validated['ids']);

        $count = match ($validated['action']) {
            'activate' => $comboOffers->whereNotNull('deactivated_at')->update(['deactivated_at' => null]),
            'deactivate' => $comboOffers->whereNull('deactivated_at')->update(['deactivated_at' => now()]),
            'delete' => $comboOffers->get()->each->delete()->count(),
        };

        $verb = ['activate' => 'activated', 'deactivate' => 'deactivated', 'delete' => 'deleted'][$validated['action']];

        return back()->with('status', $count.' '.Str::plural('combo offer', $count).' '.$verb.'.');
    }
}
