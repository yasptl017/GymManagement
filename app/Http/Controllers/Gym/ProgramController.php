<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveProgramRequest;
use App\Models\Program;
use App\Models\ProgramCancellation;
use App\Support\BranchContext;
use App\Support\ClassOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProgramController extends Controller
{
    /**
     * The Fixed Program Listing, searchable by name and filtered by program type.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(array_keys(ClassOptions::PROGRAM_TYPES))],
        ]);
        $search = trim($filters['search'] ?? '');

        $programs = $this->inScope($branchContext)
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('program_type', $type))
            ->with(['branch', 'trainers:id,name', 'cancellations' => fn ($query) => $query->whereDate('cancelled_on', '>=', today()->subDays(30))->orderBy('cancelled_on')])
            ->orderBy('start_time')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('gym.classes.programs.index', [
            'programs' => $programs,
            'filters' => $filters,
            'search' => $search,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Show the Add Program form.
     */
    public function create(BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();
        $branches = $branchContext->branches();

        return $this->form($branchContext, null, [
            'branch_id' => $branchContext->selected()?->id ?? ($branches->count() === 1 ? $branches->first()->id : null),
            'working_days' => [],
            'categories' => [],
            'trainer_ids' => [],
            'gender' => 'unisex',
            'program_type' => 'all',
        ]);
    }

    /**
     * Save a new program.
     */
    public function store(SaveProgramRequest $request): RedirectResponse
    {
        $program = new Program($request->programAttributes());
        $program->branch_id = $request->integer('branch_id');
        $program->created_by = $request->user()->id;
        $this->save($program, $request);

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.classes.programs.index')->with('status', "{$program->name} program saved.");
        }

        return redirect()->route('gym.classes.programs.create')->with('status', "{$program->name} program saved. You can add the next one.");
    }

    /**
     * Show the Edit Program form.
     */
    public function edit(Program $program, BranchContext $branchContext): View
    {
        $program = $this->find($program, $branchContext);

        return $this->form($branchContext, $program, [
            ...$program->only($program->getFillable()),
            'branch_id' => $program->branch_id,
            'start_time' => substr((string) $program->start_time, 0, 5),
            'end_time' => $program->end_time ? substr((string) $program->end_time, 0, 5) : null,
            'trainer_ids' => $program->trainers()->pluck('users.id')->all(),
        ]);
    }

    /**
     * Save changes to a program.
     */
    public function update(SaveProgramRequest $request, Program $program, BranchContext $branchContext): RedirectResponse
    {
        $program = $this->find($program, $branchContext);
        $program->fill($request->programAttributes());
        $program->branch_id = $request->integer('branch_id');
        $this->save($program, $request);

        return redirect()->route('gym.classes.programs.index')->with('status', "{$program->name} program updated.");
    }

    /**
     * Activate, deactivate or delete the ticked programs.
     */
    public function bulk(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one program first.']);

        $programs = $this->inScope($branchContext)->whereKey($validated['ids']);

        $count = match ($validated['action']) {
            'activate' => $programs->whereNotNull('deactivated_at')->update(['deactivated_at' => null]),
            'deactivate' => $programs->whereNull('deactivated_at')->update(['deactivated_at' => now()]),
            'delete' => $programs->get()->each->delete()->count(),
        };

        $verb = ['activate' => 'activated', 'deactivate' => 'deactivated', 'delete' => 'deleted'][$validated['action']];

        return back()->with('status', $count.' '.Str::plural('program', $count).' '.$verb.'.');
    }

    private function save(Program $program, SaveProgramRequest $request): void
    {
        DB::transaction(function () use ($program, $request): void {
            $program->save();
            $program->trainers()->sync($request->validated('trainer_ids', []));
        });
    }

    /**
     * @return Builder<Program>
     */
    /**
     * Program Cancellations: mark a day the program does not run.
     */
    public function cancel(Request $request, Program $program, BranchContext $branchContext): RedirectResponse
    {
        $program = $this->find($program, $branchContext);
        $data = $request->validate([
            'cancelled_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        if ($program->cancellations()->whereDate('cancelled_on', $data['cancelled_on'])->exists()) {
            throw ValidationException::withMessages(['cancelled_on' => 'The program is already cancelled on this day.']);
        }

        $cancellation = $program->cancellations()->make($data);
        $cancellation->created_by = $request->user()->id;
        $cancellation->save();

        return back()->with('status', $program->name.' cancelled on '.$cancellation->cancelled_on->format('d M Y').'.');
    }

    /**
     * Take a day off the program's cancellations, so it runs again that day.
     */
    public function restore(Program $program, ProgramCancellation $cancellation, BranchContext $branchContext): RedirectResponse
    {
        $program = $this->find($program, $branchContext);
        abort_unless($cancellation->program_id === $program->id, 404);
        $cancellation->delete();

        return back()->with('status', $program->name.' runs again on '.$cancellation->cancelled_on->format('d M Y').'.');
    }

    private function inScope(BranchContext $branchContext): Builder
    {
        return Program::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'));
    }

    private function find(Program $program, BranchContext $branchContext): Program
    {
        $branchContext->gymOrFail();

        abort_unless($branchContext->branches()->contains('id', $program->branch_id), 404);

        return $program;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function form(BranchContext $branchContext, ?Program $program, array $values): View
    {
        return view('gym.classes.programs.form', [
            'program' => $program,
            'values' => $values,
            'branches' => $branchContext->branches(),
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }
}
