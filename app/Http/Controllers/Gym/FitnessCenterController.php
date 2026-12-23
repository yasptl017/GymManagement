<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveFitnessCenterRequest;
use App\Models\Branch;
use App\Support\BranchContext;
use App\Support\FitnessCenterOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        return view('gym.fitness-center.center-form', ['branch' => new Branch(['is_active' => true]), 'step' => 1]);
    }

    public function show(Branch $center, BranchContext $context): View
    {
        $this->authorizeCenter($center, $context);

        return view('gym.fitness-center.center-show', ['branch' => $center]);
    }

    public function edit(Request $request, Branch $center, BranchContext $context): View
    {
        $this->authorizeCenter($center, $context);
        $step = min(max($request->integer('step', 1), 1), count(FitnessCenterOptions::CENTER_STEPS));

        return view('gym.fitness-center.center-form', ['branch' => $center, 'step' => $step]);
    }

    public function store(SaveFitnessCenterRequest $request, BranchContext $context): RedirectResponse
    {
        $branch = new Branch(['city' => '', 'is_active' => true]);
        $branch->gym()->associate($context->gymOrFail());
        $this->save($branch, $request);

        if ($request->wantsNextStep()) {
            return redirect()->route('gym.fitness-center.centers.edit', ['center' => $branch, 'step' => 2])->with('status', 'Fitness center added.');
        }

        return redirect()->route('gym.fitness-center.centers.index')->with('status', 'Fitness center added.');
    }

    public function update(SaveFitnessCenterRequest $request, Branch $center, BranchContext $context): RedirectResponse
    {
        $this->authorizeCenter($center, $context);
        $this->save($center, $request);
        $step = $request->step();

        if (! $request->wantsNextStep()) {
            return redirect()->route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => $step])->with('status', 'Fitness center saved.');
        }

        if ($step === count(FitnessCenterOptions::CENTER_STEPS)) {
            return redirect()->route('gym.fitness-center.centers.show', $center)->with('status', 'Fitness center saved.');
        }

        return redirect()->route('gym.fitness-center.centers.edit', ['center' => $center, 'step' => $step + 1])->with('status', 'Fitness center saved.');
    }

    /**
     * Activate or deactivate the selected centers of the current gym.
     */
    public function bulk(Request $request, BranchContext $context): RedirectResponse
    {
        $gym = $context->gymOrFail();
        $data = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('branches', 'id')->where('gym_id', $gym->id)],
        ]);
        $count = $gym->branches()->whereKey($data['ids'])->update(['is_active' => $data['action'] === 'activate']);

        return back()->with('status', $count.' fitness '.str('center')->plural($count).' '.($data['action'] === 'activate' ? 'activated' : 'deactivated').'.');
    }

    private function authorizeCenter(Branch $center, BranchContext $context): void
    {
        abort_unless($center->gym_id === $context->gymOrFail()->id, 404);
    }

    private function save(Branch $branch, SaveFitnessCenterRequest $request): void
    {
        $branch->fill($request->branchAttributes());
        $branch->profile = array_replace($branch->profile ?? [], $request->profileAttributes());
        $branch->save();
    }
}
