<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\EnquiryAnalysisRequest;
use App\Support\BranchContext;
use App\Support\EnquiryAnalysis;
use Illuminate\View\View;

class EnquiryAnalysisController extends Controller
{
    /**
     * Show enquiry totals, the month-wise graph and the "This v/s That" comparison.
     */
    public function __invoke(EnquiryAnalysisRequest $request, BranchContext $branchContext): View
    {
        $analysis = new EnquiryAnalysis($branchContext->inScope()->pluck('id'));
        $year = $request->year();

        $sides = collect(EnquiryAnalysisRequest::SIDES)->mapWithKeys(function (string $side) use ($request, $analysis): array {
            $choice = $request->side($side);

            return [$side => [...$choice, 'data' => $analysis->segment($choice['from'], $choice['to'], $choice['rep'])]];
        })->all();

        return view('gym.enquiries.analysis', [
            'overview' => $analysis->overview(),
            'genderByStatus' => $analysis->genderByStatus(),
            'year' => $year,
            'years' => $analysis->years(),
            'monthly' => $analysis->monthly($year),
            'sides' => $sides,
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }
}
