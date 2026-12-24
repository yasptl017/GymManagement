<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveStaffTargetRequest;
use App\Models\StaffTarget;
use App\Support\BranchContext;
use App\Support\StaffOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffTargetController extends Controller
{
    /**
     * Sales targets assigned to staff and trainers in the selected branch.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'employee' => ['nullable', 'integer'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'for_year' => ['nullable', 'integer', 'between:2000,2100'],
            'edit' => ['nullable', 'integer'],
        ]);
        $query = StaffTarget::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id')->all());
        $editing = isset($filters['edit']) ? (clone $query)->findOrFail($filters['edit']) : null;

        $targets = $query->with(['user:id,name', 'branch:id,name'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                // Match the employee's name, or their staff / trainer ID such as "ST-42" or "42".
                $employeeId = preg_match('/^(?:[A-Z]{2}-)?(\d+)$/i', $search, $matches) ? (int) $matches[1] : null;
                $query->where(fn (Builder $query) => $query
                    ->whereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$search}%"))
                    ->when($employeeId, fn (Builder $query, int $id) => $query->orWhere('user_id', $id)));
            })
            ->when($filters['employee'] ?? null, fn (Builder $query, int $userId) => $query->where('user_id', $userId))
            ->when($filters['month'] ?? null, fn (Builder $query, int $month) => $query->where('month', $month))
            ->when($filters['for_year'] ?? null, fn (Builder $query, int $year) => $query->where('year', $year))
            ->orderByDesc('year')->orderByDesc('month')->latest()
            ->paginate(25)->withQueryString();

        return view('gym.staff.targets', [
            'targets' => $targets,
            'editing' => $editing,
            'filters' => $filters,
            'employees' => StaffOptions::employees($branchContext),
            'branches' => $branchContext->branches(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Assign a target to an employee for each ticked month.
     */
    public function store(SaveStaffTargetRequest $request): RedirectResponse
    {
        $months = $request->validated('months');

        DB::transaction(function () use ($request, $months): void {
            foreach ($months as $month) {
                $target = new StaffTarget([...$request->safe()->only(['year', 'target_type', 'commission_type']), 'month' => $month, 'levels' => $request->levels()]);
                $target->forceFill([
                    'branch_id' => $request->integer('branch_id'),
                    'user_id' => $request->integer('user_id'),
                    'assigned_by' => $request->user()->id,
                ])->save();
            }
        });

        return redirect()->route('gym.staff.targets.index')
            ->with('status', count($months).' '.Str::plural('target', count($months)).' assigned.');
    }

    public function update(SaveStaffTargetRequest $request, StaffTarget $target): RedirectResponse
    {
        $target->fill([...$request->safe()->only(['year', 'target_type', 'commission_type']), 'month' => $request->validated('months')[0], 'levels' => $request->levels()]);
        $target->forceFill(['branch_id' => $request->integer('branch_id'), 'user_id' => $request->integer('user_id')])->save();

        return redirect()->route('gym.staff.targets.index')->with('status', 'Target updated.');
    }

    public function destroy(StaffTarget $target, BranchContext $branchContext): RedirectResponse
    {
        abort_unless($branchContext->branches()->contains('id', $target->branch_id), 404);
        $target->delete();

        return redirect()->route('gym.staff.targets.index')->with('status', 'Target deleted.');
    }

    /**
     * Delete the ticked targets.
     */
    public function bulk(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one target first.']);

        $count = StaffTarget::query()->whereIn('branch_id', $branchContext->branches()->pluck('id')->all())->whereKey($validated['ids'])->delete();

        return redirect()->route('gym.staff.targets.index')->with('status', $count.' '.Str::plural('target', $count).' deleted.');
    }
}
