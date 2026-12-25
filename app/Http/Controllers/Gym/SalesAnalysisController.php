<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Support\AccountOptions;
use App\Support\AnalysisOptions;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\MoneyAnalysis;
use App\Support\SalesAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Follow up, Conversion, Enquiry Conversion Report and Lead Source analysis pages.
 */
class SalesAnalysisController extends Controller
{
    /**
     * Calls made in a date range: per day, by outcome, by type and by staff member.
     */
    public function followUps(Request $request, BranchContext $branchContext): View
    {
        $sales = $this->sales($branchContext);
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'staff' => ['nullable', Rule::in($branchContext->employees()->pluck('id')->map(fn (int $id): string => (string) $id)->all())],
        ]);
        $from = Carbon::parse($filters['from'] ?? today());
        $to = Carbon::parse($filters['to'] ?? today());

        return view('gym.analysis.follow-ups', [
            'figures' => $sales->followUps($from, $to, isset($filters['staff']) ? (int) $filters['staff'] : null, $this->names($branchContext)),
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
            'employees' => $branchContext->employees(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * How many enquiries became members: overall, by month and "This v/s That".
     */
    public function conversion(Request $request, BranchContext $branchContext): View
    {
        $sales = $this->sales($branchContext);
        $input = $request->validate(AnalysisOptions::sideRules());
        $year = AnalysisOptions::year($request);

        return view('gym.analysis.conversion', [
            'ratio' => $sales->overallRatio(),
            'year' => $year,
            'monthly' => $sales->monthlyConversions($year),
            'sides' => collect(AnalysisOptions::sides($input, 1))->map(fn (array $side): array => [...$side, ...$sales->conversionSegment($side['from'], $side['to'])])->all(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Each client rep's enquiries, conversions and sales in a date range.
     */
    public function staffConversion(Request $request, BranchContext $branchContext): View
    {
        $sales = $this->sales($branchContext);
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = Carbon::parse($filters['from'] ?? today()->startOfMonth());
        $to = Carbon::parse($filters['to'] ?? today());

        return view('gym.analysis.staff-conversion', [
            'rows' => $sales->staffConversions($from, $to, $this->names($branchContext)),
            'from' => $from,
            'to' => $to,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Enquiries and conversions per source of promotion.
     */
    public function leadSources(Request $request, BranchContext $branchContext): View|StreamedResponse
    {
        $sales = $this->sales($branchContext);
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['Last_30_Days', 'Custom'])],
            'from' => ['nullable', 'required_if:period,Custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,Custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'export' => ['nullable', 'boolean'],
        ]);
        $period = $filters['period'] ?? 'Last_30_Days';
        [$from, $to] = $period === 'Custom'
            ? [Carbon::parse($filters['from']), Carbon::parse($filters['to'])]
            : AccountOptions::periodRange('Last_30_Days');
        $rows = $sales->leadSources($from, $to);
        $columns = ['Lead Source', 'Total Enquiries', 'Open', 'Not Interested', 'Spot Conversion', 'Followup Conversion', 'Total Conversion', 'Percentage', 'Conversion Base Price', 'Conversion Sale Price'];

        if ($request->boolean('export')) {
            return response()->streamDownload(function () use ($rows, $columns): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, $columns);
                foreach ($rows as $source => $row) {
                    fputcsv($output, array_map(fn (mixed $value): string => Csv::safeCell($value), [$source, ...array_values($row)]));
                }
                fclose($output);
            }, 'lead-source-analysis-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('gym.analysis.lead-sources', [
            'rows' => $rows,
            'columns' => $columns,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    private function sales(BranchContext $branchContext): SalesAnalysis
    {
        $gym = $branchContext->gymOrFail();
        $ids = $branchContext->inScope()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();

        return new SalesAnalysis($ids, new MoneyAnalysis($ids, $gym->id));
    }

    /**
     * @return Collection<int, string>
     */
    private function names(BranchContext $branchContext): Collection
    {
        $ids = $branchContext->inScope()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();

        return (new MoneyAnalysis($ids, $branchContext->gymOrFail()->id))->staffNames();
    }
}
