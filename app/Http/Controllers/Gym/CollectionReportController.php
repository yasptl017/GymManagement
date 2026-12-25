<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Support\AnalysisOptions;
use App\Support\BranchContext;
use App\Support\CollectionReport;
use App\Support\Csv;
use App\Support\MoneyAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Collection Report: collections, sales or changed receipts of up to three months, as CSV or a printable page.
 */
class CollectionReportController extends Controller
{
    /**
     * Show the report form, or send the chosen report.
     */
    public function __invoke(Request $request, BranchContext $branchContext): View|StreamedResponse
    {
        $gym = $branchContext->gymOrFail();

        if (! $request->hasAny(['export', 'print'])) {
            return view('gym.analysis.collection-report', ['selectedBranch' => $branchContext->selected()]);
        }

        $validated = validator($request->query(), [
            'report' => ['required', Rule::in(array_keys(AnalysisOptions::COLLECTION_REPORTS))],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'export' => ['nullable', 'boolean'],
            'print' => ['nullable', 'boolean'],
        ])->after(function (Validator $validator) use ($request): void {
            if ($validator->errors()->isEmpty() && Carbon::parse($request->query('from'))->addMonthsNoOverflow(AnalysisOptions::REPORT_MONTHS)->lt(Carbon::parse($request->query('to')))) {
                $validator->errors()->add('to', 'Choose a range of at most '.AnalysisOptions::REPORT_MONTHS.' months.');
            }
        })->validate();

        $ids = $branchContext->inScope()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $from = Carbon::parse($validated['from']);
        $to = Carbon::parse($validated['to']);
        $report = (new CollectionReport($ids, (new MoneyAnalysis($ids, $gym->id))->ptPlanIds()))->build($validated['report'], $from, $to);
        $title = AnalysisOptions::COLLECTION_REPORTS[$validated['report']];

        if ($request->boolean('print')) {
            return view('gym.accounts.print-register', [
                'title' => str_replace('Excel ', '', $title),
                'subtitle' => $from->format('d M Y').' to '.$to->format('d M Y'),
                'columns' => $report['columns'],
                'rows' => collect($report['rows'])->map(fn (array $row): array => ['cells' => $row]),
            ]);
        }

        return response()->streamDownload(function () use ($report): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, $report['columns']);
            foreach ($report['rows'] as $row) {
                fputcsv($output, array_map(fn (string $value): string => Csv::safeCell($value), array_values($row)));
            }
            fclose($output);
        }, $validated['report'].'-report-'.$from->toDateString().'-to-'.$to->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
