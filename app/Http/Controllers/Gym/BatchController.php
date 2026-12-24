<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveBatchRequest;
use App\Models\Batch;
use App\Support\BranchContext;
use App\Support\ClassOptions;
use App\Support\MembershipPlanOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BatchController extends Controller
{
    /**
     * The Batch Listing: active batches, or the deactivated ones, searchable by name and filtered by service and days.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'days' => ['nullable', 'array'],
            'days.*' => [Rule::in(array_keys(ClassOptions::DAYS))],
            'view' => ['nullable', Rule::in(['deactivated'])],
        ]);
        $search = trim($filters['search'] ?? '');

        $batches = $this->inScope($branchContext)
            ->when(($filters['view'] ?? null) === 'deactivated', fn (Builder $query) => $query->whereNotNull('deactivated_at'), fn (Builder $query) => $query->active())
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('room_name', 'like', "%{$search}%")))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->whereJsonContains('categories', $category))
            ->when($filters['days'] ?? [], fn (Builder $query, array $days) => $query->where(function (Builder $query) use ($days): void {
                foreach ($days as $day) {
                    $query->orWhereJsonContains('working_days', $day);
                }
            }))
            ->with(['branch', 'trainers:id,name'])
            ->withCount('members')
            ->orderBy('start_time')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('gym.classes.batches.index', [
            'batches' => $batches,
            'filters' => $filters,
            'search' => $search,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Show the Add Batch form.
     */
    public function create(BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();
        $branches = $branchContext->branches();

        return $this->form($branchContext, null, [
            'branch_id' => $branchContext->selected()?->id ?? ($branches->count() === 1 ? $branches->first()->id : null),
            'working_days' => array_keys(ClassOptions::DAYS),
            'categories' => [],
            'trainer_ids' => [],
            'gender' => 'unisex',
        ]);
    }

    /**
     * Save a new batch.
     */
    public function store(SaveBatchRequest $request): RedirectResponse
    {
        $batch = new Batch($request->batchAttributes());
        $batch->branch_id = $request->integer('branch_id');
        $batch->created_by = $request->user()->id;

        $this->save($batch, $request);

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.classes.batches.index')->with('status', "{$batch->name} batch saved.");
        }

        return redirect()->route('gym.classes.batches.create')->with('status', "{$batch->name} batch saved. You can add the next one.");
    }

    /**
     * Show the Edit Batch form.
     */
    public function edit(Batch $batch, BranchContext $branchContext): View
    {
        $batch = $this->find($batch, $branchContext);

        return $this->form($branchContext, $batch, [
            ...$batch->only($batch->getFillable()),
            'branch_id' => $batch->branch_id,
            'start_date' => $batch->start_date?->toDateString(),
            'end_date' => $batch->end_date?->toDateString(),
            'start_time' => substr((string) $batch->start_time, 0, 5),
            'end_time' => $batch->end_time ? substr((string) $batch->end_time, 0, 5) : null,
            'trainer_ids' => $batch->trainers()->pluck('users.id')->all(),
        ]);
    }

    /**
     * Save changes to a batch.
     */
    public function update(SaveBatchRequest $request, Batch $batch, BranchContext $branchContext): RedirectResponse
    {
        $batch = $this->find($batch, $branchContext);
        $batch->fill($request->batchAttributes());
        $batch->branch_id = $request->integer('branch_id');

        $this->save($batch, $request);

        return redirect()->route('gym.classes.batches.index')->with('status', "{$batch->name} batch updated.");
    }

    /**
     * Activate, deactivate or delete the ticked batches.
     */
    public function bulk(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one batch first.']);

        $batches = $this->inScope($branchContext)->whereKey($validated['ids']);

        $count = match ($validated['action']) {
            'activate' => $batches->whereNotNull('deactivated_at')->update(['deactivated_at' => null]),
            'deactivate' => $batches->whereNull('deactivated_at')->update(['deactivated_at' => now()]),
            'delete' => $batches->get()->each->delete()->count(),
        };

        $verb = ['activate' => 'activated', 'deactivate' => 'deactivated', 'delete' => 'deleted'][$validated['action']];

        return back()->with('status', $count.' '.Str::plural('batch', $count).' '.$verb.'.');
    }

    /**
     * Save the batch with its banner and trainers.
     */
    private function save(Batch $batch, SaveBatchRequest $request): void
    {
        $banner = $request->file('banner')?->store('batches', 'public');

        DB::transaction(function () use ($batch, $request, $banner): void {
            if ($banner) {
                $batch->banner_path = $banner;
            }
            $batch->save();
            $batch->trainers()->sync($request->validated('trainer_ids', []));
        });
    }

    /**
     * @return Builder<Batch>
     */
    private function inScope(BranchContext $branchContext): Builder
    {
        return Batch::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'));
    }

    private function find(Batch $batch, BranchContext $branchContext): Batch
    {
        $branchContext->gymOrFail();

        abort_unless($branchContext->branches()->contains('id', $batch->branch_id), 404);

        return $batch;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function form(BranchContext $branchContext, ?Batch $batch, array $values): View
    {
        return view('gym.classes.batches.form', [
            'batch' => $batch,
            'values' => $values,
            'branches' => $branchContext->branches(),
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }
}
