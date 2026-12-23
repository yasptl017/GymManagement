<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveFitnessCenterRequest;
use App\Models\Branch;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FitnessCenterController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:200']]);
        $branches = $context->gymOrFail()->branches()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('gym.fitness-center.centers', compact('branches'));
    }

    public function create(): View
    {
        return view('gym.fitness-center.center-form', ['branch' => new Branch(['is_active' => true]), 'readOnly' => false]);
    }

    public function show(Branch $center, BranchContext $context): View
    {
        abort_unless($center->gym_id === $context->gymOrFail()->id, 404);

        return view('gym.fitness-center.center-form', ['branch' => $center, 'readOnly' => true]);
    }

    public function edit(Branch $center, BranchContext $context): View
    {
        abort_unless($center->gym_id === $context->gymOrFail()->id, 404);

        return view('gym.fitness-center.center-form', ['branch' => $center, 'readOnly' => false]);
    }

    public function store(SaveFitnessCenterRequest $request, BranchContext $context): RedirectResponse
    {
        $branch = new Branch;
        $branch->gym()->associate($context->gymOrFail());
        $this->save($branch, $request);

        return redirect()->route('gym.fitness-center.centers.index')->with('status', 'Fitness center added.');
    }

    public function update(SaveFitnessCenterRequest $request, Branch $center, BranchContext $context): RedirectResponse
    {
        abort_unless($center->gym_id === $context->gymOrFail()->id, 404);
        $this->save($center, $request);

        return redirect()->route('gym.fitness-center.centers.index')->with('status', 'Fitness center saved.');
    }

    private function save(Branch $branch, SaveFitnessCenterRequest $request): void
    {
        $base = ['name', 'city', 'address', 'phone', 'is_active'];
        $branch->fill($request->safe()->only($base));
        $branch->profile = $request->safe()->except($base);
        $branch->save();
    }
}
