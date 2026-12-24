<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Program;
use App\Models\ProgramAttendance;
use App\Support\BranchContext;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgramAttendanceController extends Controller
{
    /**
     * The Program Attendance Listing for a date range, optionally for one program.
     */
    public function index(Request $request, BranchContext $branchContext): View|StreamedResponse
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'program' => ['nullable', 'integer'],
            'export' => ['nullable', 'boolean'],
        ]);
        $from = Carbon::parse($filters['from'] ?? today());
        $to = Carbon::parse($filters['to'] ?? today());

        $attendances = ProgramAttendance::query()
            ->whereIn('program_id', $this->programs($branchContext)->select('id'))
            ->whereDate('attended_at', '>=', $from)
            ->whereDate('attended_at', '<=', $to)
            ->when($filters['program'] ?? null, fn (Builder $query, int $program) => $query->where('program_id', $program))
            ->with(['program', 'member'])
            ->latest('attended_at');

        if ($request->boolean('export')) {
            return response()->streamDownload(function () use ($attendances): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, ['Customer Name', 'Mobile', 'Program', 'Attended At']);
                foreach ($attendances->lazy(200) as $attendance) {
                    fputcsv($output, array_map(Csv::safeCell(...), [$attendance->member->customer_name, $attendance->member->contact_number, $attendance->program->name, $attendance->attended_at->format('Y-m-d H:i')]));
                }
                fclose($output);
            }, 'program-attendance-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('gym.classes.programs.attendance', [
            'attendances' => $attendances->paginate(25)->withQueryString(),
            'filters' => $filters,
            'from' => $from,
            'to' => $to,
            'programs' => $this->programs($branchContext)->orderBy('name')->get(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Mark a client, found by their code, as having attended a program.
     */
    public function store(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'program_id' => ['required', 'integer', Rule::in($this->programs($branchContext)->active()->pluck('id')->all())],
            'member_code' => ['required', 'string', 'max:32'],
            'attended_at' => ['required', 'date', 'before_or_equal:now'],
        ], ['program_id.in' => 'Choose one of your active programs.']);

        $program = Program::findOrFail($validated['program_id']);
        $memberId = Enquiry::idFromCode($validated['member_code']);
        $member = $memberId === null ? null : Enquiry::query()->whereIn('branch_id', $branchContext->branches()->pluck('id'))->active()->find($memberId);

        if ($member === null) {
            return back()->withInput()->withErrors(['member_code' => 'No active client has this code. Use "Lookup member code" to find it.']);
        }

        $attendance = new ProgramAttendance(['attended_at' => $validated['attended_at']]);
        $attendance->program_id = $program->id;
        $attendance->enquiry_id = $member->id;
        $attendance->recorded_by = $request->user()->id;
        $attendance->save();

        return back()->with('status', "{$member->customer_name} marked present for {$program->name}.");
    }

    /**
     * @return Builder<Program>
     */
    private function programs(BranchContext $branchContext): Builder
    {
        return Program::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'));
    }
}
