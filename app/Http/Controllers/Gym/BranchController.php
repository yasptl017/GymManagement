<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\MemberAttendance;
use App\Models\TrainerProfile;
use App\Support\AccountOptions;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\GymFigures;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BranchController extends Controller
{
    /**
     * List every branch of the gym with its members, trainers and today's check-ins.
     */
    public function index(BranchContext $branchContext): View
    {
        $branches = $branchContext->branches();
        $ids = $branches->pluck('id')->all();

        $members = Enquiry::query()->whereIn('branch_id', $ids)->members()->active()
            ->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->toBase()->pluck('total', 'branch_id');
        $trainers = TrainerProfile::query()->whereIn('branch_id', $ids)
            ->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->toBase()->pluck('total', 'branch_id');
        $checkIns = MemberAttendance::query()->whereIn('branch_id', $ids)->whereDate('checked_in_at', today())
            ->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->toBase()->pluck('total', 'branch_id');

        return view('gym.branches.index', [
            'gym' => $branchContext->gymOrFail(),
            'selectedBranch' => $branchContext->selected(),
            'branches' => $branches->map(fn (Branch $branch): array => [
                'branch' => $branch,
                'members' => (int) ($members[$branch->id] ?? 0),
                'trainers' => (int) ($trainers[$branch->id] ?? 0),
                'check_ins' => (int) ($checkIns[$branch->id] ?? 0),
            ]),
        ]);
    }

    /**
     * Branch Analysis: enquiries, collections, balances and billing of each branch side by side.
     */
    public function analysis(Request $request, BranchContext $branchContext): View|StreamedResponse
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'period' => ['nullable', Rule::in(array_keys(AccountOptions::PERIODS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
            'export' => ['nullable', 'boolean'],
        ]);
        $period = $filters['period'] ?? 'All_Data';
        [$from, $to] = $period === 'Custom'
            ? [isset($filters['from']) ? Carbon::parse($filters['from']) : null, isset($filters['to']) ? Carbon::parse($filters['to']) : null]
            : (AccountOptions::periodRange($period) ?? [null, null]);
        $search = trim($filters['search'] ?? '');

        $branches = $branchContext->branches()
            ->when($search !== '', fn (Collection $branches) => $branches->filter(fn (Branch $branch): bool => str_contains(mb_strtolower($branch->name.' '.$branch->city), mb_strtolower($search))))
            ->values();
        $rows = $this->rows($branches, $from, $to);
        $columns = [
            'Branch Name' => 'name', 'Area' => 'area', 'Total Open Enquiries' => 'open_enquiries',
            "Today's New Enquiries" => 'today_enquiries', "Yesterday's New Enquiries" => 'yesterday_enquiries',
            "Today's Collection (Paid Amt.)" => 'today_collection', "Yesterday's Collection (Paid Amt.)" => 'yesterday_collection',
            'Total Collection (Paid Amt.)' => 'collection', 'Total Balance Amount' => 'balance', 'Total Billing Amount' => 'billing',
        ];

        if ($request->boolean('export')) {
            return response()->streamDownload(function () use ($rows, $columns): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, array_keys($columns));
                foreach ($rows as $row) {
                    fputcsv($output, array_map(fn (string $key) => Csv::safeCell((string) $row[$key]), $columns));
                }
                fclose($output);
            }, 'branch-analysis-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('gym.branches.analysis', [
            'rows' => $rows,
            'filters' => $filters,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * @param  Collection<int, Branch>  $branches
     * @return Collection<int, array<string, mixed>>
     */
    private function rows(Collection $branches, ?Carbon $from, ?Carbon $to): Collection
    {
        $figures = new GymFigures($branches->pluck('id')->all());
        $yesterday = today()->subDay();
        $openEnquiries = $figures->openEnquiries();
        $todayEnquiries = $figures->newEnquiries(today());
        $yesterdayEnquiries = $figures->newEnquiries($yesterday);
        $todayCollection = $figures->collected(today(), today());
        $yesterdayCollection = $figures->collected($yesterday, $yesterday);
        $collection = $figures->collected($from, $to);
        $balance = $figures->balanceDue();
        $billing = $figures->billed($from, $to);

        return $branches->map(fn (Branch $branch): array => [
            'branch' => $branch,
            'name' => $branch->name,
            'area' => $branch->city,
            'open_enquiries' => $openEnquiries[$branch->id] ?? 0,
            'today_enquiries' => $todayEnquiries[$branch->id] ?? 0,
            'yesterday_enquiries' => $yesterdayEnquiries[$branch->id] ?? 0,
            'today_collection' => $todayCollection[$branch->id] ?? 0.0,
            'yesterday_collection' => $yesterdayCollection[$branch->id] ?? 0.0,
            'collection' => $collection[$branch->id] ?? 0.0,
            'balance' => $balance[$branch->id] ?? 0.0,
            'billing' => $billing[$branch->id] ?? 0.0,
        ]);
    }
}
