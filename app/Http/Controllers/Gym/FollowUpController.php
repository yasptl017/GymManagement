<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListFollowUpsRequest;
use App\Models\EnquiryFollowUp;
use App\Support\BranchContext;
use App\Support\FollowUpFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    /**
     * Show the follow-up dashboard: missed, done or expected follow-ups, with staff insights.
     */
    public function index(ListFollowUpsRequest $request, BranchContext $branchContext): View
    {
        $filter = $request->filter();
        $branchIds = $branchContext->inScope()->pluck('id');
        $inScope = fn (): Builder => EnquiryFollowUp::query()->inBranches($branchIds);

        $followUps = $filter->order($filter->apply($inScope()))
            ->with(['enquiry.branch', 'enquiry.clientRep', 'assignee', 'creator'])
            ->paginate(20)
            ->withQueryString();

        $modeCounts = collect(FollowUpFilter::MODES)->map(
            fn (string $label, string $mode): int => (new FollowUpFilter([...$filter->values, 'mode' => $mode]))->apply($inScope())->count(),
        );

        $employees = $branchContext->employees();

        return view('gym.follow-ups.index', [
            'followUps' => $followUps,
            'filter' => $filter,
            'modeCounts' => $modeCounts,
            'staffInsights' => $this->staffInsights($inScope, $employees),
            'employees' => $employees,
            'selectedBranch' => $branchContext->selected(),
            'currentUserId' => $request->user()->id,
        ]);
    }

    /**
     * Per staff member: missed, due today and expected follow-ups, and follow-ups done today.
     *
     * @param  callable(): Builder<EnquiryFollowUp>  $inScope
     * @param  Collection<int, mixed>  $employees
     * @return Collection<int, array{name: string, missed: int, today: int, expected: int, done_today: int}>
     */
    private function staffInsights(callable $inScope, Collection $employees): Collection
    {
        $countBy = fn (Builder $query, string $column): Collection => $query
            ->selectRaw("{$column} as staff_id, count(*) as total")
            ->groupBy($column)
            ->toBase()
            ->pluck('total', 'staff_id')
            ->mapWithKeys(fn (int|string $total, int|string|null $staffId): array => [(int) $staffId => (int) $total]);

        $counts = [
            'missed' => $countBy($inScope()->pending()->whereDate('next_followup_date', '<', today()), 'assigned_to_id'),
            'today' => $countBy($inScope()->pending()->whereDate('next_followup_date', today()), 'assigned_to_id'),
            'expected' => $countBy($inScope()->pending()->whereDate('next_followup_date', '>', today()), 'assigned_to_id'),
            'done_today' => $countBy($inScope()->whereDate('created_at', today()), 'created_by'),
        ];

        $staff = $employees->map(fn ($employee): array => ['id' => $employee->id, 'name' => $employee->name])
            ->push(['id' => 0, 'name' => 'System Generated']);

        return $staff
            ->map(fn (array $member): array => [
                'name' => $member['name'],
                ...collect($counts)->map(fn (Collection $totals): int => $totals->get($member['id'], 0))->all(),
            ])
            ->reject(fn (array $row): bool => $row['name'] === 'System Generated' && $row['missed'] + $row['today'] + $row['expected'] + $row['done_today'] === 0)
            ->values();
    }
}
