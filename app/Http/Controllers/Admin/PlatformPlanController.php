<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlatformPlanController extends Controller
{
    /**
     * The software plans sold to gyms, with how many gyms run each today.
     */
    public function index(): View
    {
        return view('admin.platform-plans.index', [
            'plans' => PlatformPlan::query()
                ->withCount(['subscriptions as running_count' => fn ($query) => $query->current()])
                ->withSum(['subscriptions as revenue' => fn ($query) => $query->whereNull('cancelled_at')], 'amount')
                ->orderByDesc('is_active')->orderBy('price')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $plan = PlatformPlan::query()->create($this->validated($request));

        return back()->with('status', "{$plan->name} plan added.");
    }

    public function update(Request $request, PlatformPlan $platformPlan): RedirectResponse
    {
        $platformPlan->update($this->validated($request));

        return back()->with('status', "{$platformPlan->name} plan saved. Gyms already on it keep the limits they bought.");
    }

    /**
     * Delete a plan never sold; a sold plan can only be switched off.
     */
    public function destroy(PlatformPlan $platformPlan): RedirectResponse
    {
        abort_if($platformPlan->subscriptions()->exists(), 422, 'This plan has been sold. Switch it off instead.');
        $platformPlan->delete();

        return back()->with('status', "{$platformPlan->name} plan deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'duration_months' => ['required', 'integer', Rule::in(array_keys(PlatformPlan::DURATIONS))],
            'max_branches' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'max_members' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return [...$data, 'is_active' => $request->boolean('is_active')];
    }
}
