<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreMembershipPlanRequest;
use App\Models\Gym;
use App\Models\MembershipPlan;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\MembershipPlanOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MembershipPlanController extends Controller
{
    /**
     * My Membership Plans: active plans (or the deactivated ones), searchable and filtered by category.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        [$filters, $plans] = $this->filtered($request, $branchContext);

        return view('gym.membership-plans.index', [
            'plans' => $plans->with(['trainers:id,name', 'creator:id,name', 'branch:id,name'])->paginate(25)->withQueryString(),
            'filters' => $filters,
            'gymName' => $branchContext->gymOrFail()->name,
        ]);
    }

    /**
     * Download the listed plans as CSV.
     */
    public function export(Request $request, BranchContext $branchContext): StreamedResponse
    {
        [, $plans] = $this->filtered($request, $branchContext);
        $gymName = $branchContext->gymOrFail()->name;

        return response()->streamDownload(function () use ($plans, $gymName): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Plan Name', 'Plan Code', 'Fitness center', 'Services', 'Status', 'Tenure', 'Price', 'Discount Price', 'Created by']);

            foreach ($plans->with(['creator:id,name', 'branch:id,name'])->lazy(200) as $plan) {
                fputcsv($output, array_map(Csv::safeCell(...), [
                    $plan->name, $plan->code, $plan->branch?->name ?? $gymName, implode(', ', $plan->category_labels),
                    $plan->deactivated_at ? 'Deactivated' : 'Active', $plan->tenure_label,
                    $plan->price, $plan->discounted_price ?? '', $plan->creator?->name ?? '',
                ]));
            }

            fclose($output);
        }, 'membership-plans-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Show the Add Membership Plan form.
     */
    public function create(BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        return view('gym.membership-plans.create', [
            'plan' => null,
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
        $branchId = $branchContext->branchIdFor($request);
        $imagePath = $request->file('image')?->store('membership-plans', 'public');

        $plan = DB::transaction(function () use ($request, $branchContext, $imagePath, $branchId): MembershipPlan {
            $plan = $branchContext->gymOrFail()->membershipPlans()->make($request->planAttributes());
            $plan->branch_id = $branchId;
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

    /**
     * Show the Edit Membership Plan form.
     */
    public function edit(MembershipPlan $membershipPlan, BranchContext $branchContext): View
    {
        $plan = $this->find($membershipPlan, $branchContext);

        return view('gym.membership-plans.create', [
            'plan' => $plan,
            'values' => [
                ...$plan->only($plan->getFillable()),
                'trainer_ids' => $plan->trainers()->pluck('users.id')->all(),
            ],
            'trainers' => $branchContext->trainers(),
        ]);
    }

    /**
     * Save changes to a membership plan. Subscriptions already sold keep their own price and dates.
     */
    public function update(StoreMembershipPlanRequest $request, MembershipPlan $membershipPlan, BranchContext $branchContext): RedirectResponse
    {
        $plan = $this->find($membershipPlan, $branchContext);
        $branchId = $branchContext->branchIdFor($request, $plan);
        $imagePath = $request->file('image')?->store('membership-plans', 'public');
        $oldImage = $imagePath ? $plan->image_path : null;

        DB::transaction(function () use ($request, $plan, $imagePath, $branchId): void {
            $plan->fill($request->planAttributes());
            $plan->branch_id = $branchId;

            if ($imagePath) {
                $plan->image_path = $imagePath;
            }

            $plan->save();
            $plan->trainers()->sync($request->trainerIds());
        });

        if ($oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('gym.membership-plans.index')->with('status', "{$plan->name} membership plan updated.");
    }

    /**
     * Activate, deactivate or delete the ticked plans. A plan that has been sold cannot be deleted, only deactivated.
     */
    public function bulk(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();

        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one membership plan first.']);

        $plans = $branchContext->editableIn($gym->membershipPlans())->whereKey($validated['ids']);

        if ($validated['action'] === 'delete') {
            $sold = (clone $plans)->has('subscriptions')->count();
            $count = $plans->doesntHave('subscriptions')->get()->each->delete()->count();
            $message = $count.' '.Str::plural('plan', $count).' deleted.';

            return back()->with('status', $sold > 0 ? $message.' '.$sold.' sold '.Str::plural('plan', $sold).' kept: deactivate '.($sold === 1 ? 'it' : 'them').' instead.' : $message);
        }

        $count = $validated['action'] === 'activate'
            ? $plans->whereNotNull('deactivated_at')->update(['deactivated_at' => null])
            : $plans->whereNull('deactivated_at')->update(['deactivated_at' => now()]);

        return back()->with('status', $count.' '.Str::plural('plan', $count).' '.$validated['action'].'d.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: HasMany<MembershipPlan, Gym>}
     */
    private function filtered(Request $request, BranchContext $branchContext): array
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'view' => ['nullable', Rule::in(['deactivated'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $planId = MembershipPlan::idFromCode($search);

        $plans = $branchContext->availableIn($branchContext->gymOrFail()->membershipPlans())
            ->when(($filters['view'] ?? null) === 'deactivated', fn (Builder $query) => $query->whereNotNull('deactivated_at'), fn (Builder $query) => $query->whereNull('deactivated_at'))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->when($planId, fn (Builder $query, int $id) => $query->orWhereKey($id))))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereJsonContains('categories', $category))
            ->orderBy('app_sequence')
            ->orderBy('name');

        return [$filters, $plans];
    }

    private function find(MembershipPlan $plan, BranchContext $branchContext): MembershipPlan
    {
        $branchContext->ensureEditable($plan);

        return $plan;
    }
}
