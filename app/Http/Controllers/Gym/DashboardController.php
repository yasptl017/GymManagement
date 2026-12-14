<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\BranchContext;
use App\Support\DemoBranchData;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the gym admin dashboard for the selected branch, or all branches.
     */
    public function __invoke(BranchContext $branchContext): View
    {
        $gym = $branchContext->gymOrFail();
        $branches = $branchContext->inScope();
        $totals = DemoBranchData::totalsFor($branches);

        return view('gym.dashboard', [
            'gym' => $gym,
            'selectedBranch' => $branchContext->selected(),
            'stats' => [
                ['label' => 'Active Members', 'value' => number_format($totals['active']), 'hint' => number_format($totals['members']).' total', 'icon' => 'users', 'tone' => 'indigo'],
                ['label' => "Today's Check-ins", 'value' => number_format($totals['check_ins']), 'hint' => 'Since opening', 'icon' => 'clock', 'tone' => 'sky'],
                ['label' => 'Revenue This Month', 'value' => '₹'.number_format($totals['revenue']), 'hint' => 'Collected', 'icon' => 'credit-card', 'tone' => 'emerald'],
                ['label' => 'Expiring This Week', 'value' => number_format($totals['expiring']), 'hint' => 'Need renewal', 'icon' => 'bell', 'tone' => 'amber'],
            ],
            'branchSummaries' => $branches->map(fn (Branch $branch): array => [
                'branch' => $branch,
                ...DemoBranchData::statsFor($branch),
            ]),
            'recentMembers' => DemoBranchData::membersFor($branches)->take(6),
            'classes' => DemoBranchData::classesFor($branches),
        ]);
    }
}
