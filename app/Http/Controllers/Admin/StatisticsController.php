<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gym;
use App\Support\AccountOptions;
use App\Support\Csv;
use App\Support\PlatformStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatisticsController extends Controller
{
    /**
     * Platform statistics: each gym's members, sales, enquiries, collections and check-ins for a period,
     * with the totals and the last twelve months.
     */
    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(array_keys(AccountOptions::PERIODS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', Rule::in(['members', 'live_members', 'memberships_sold', 'enquiries', 'collected', 'check_ins'])],
            'export' => ['nullable', 'boolean'],
        ]);
        $period = $filters['period'] ?? 'This_Month';
        [$from, $to] = $period === 'Custom'
            ? [isset($filters['from']) ? Carbon::parse($filters['from']) : null, isset($filters['to']) ? Carbon::parse($filters['to']) : null]
            : (AccountOptions::periodRange($period) ?? [null, null]);
        $sort = $filters['sort'] ?? 'collected';

        $gyms = Gym::query()->with('owner:id,name')->orderBy('name')->get(['id', 'name', 'owner_id', 'status', 'parent_gym_id']);
        $figures = PlatformStats::perGym($gyms->pluck('id'), $from, $to);
        $rows = $gyms->map(fn (Gym $gym): array => ['gym' => $gym, ...$figures[$gym->id]])->sortByDesc($sort)->values();
        $totals = collect(['branches', 'members', 'live_members', 'memberships_sold', 'enquiries', 'collected', 'check_ins', 'staff'])
            ->mapWithKeys(fn (string $key): array => [$key => $rows->sum($key)]);

        if ($request->boolean('export')) {
            return response()->streamDownload(function () use ($rows): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, ['Gym', 'Owner', 'Status', 'Branches', 'Members', 'Live Members', 'Memberships Sold', 'Enquiries', 'Collected', 'Check-ins', 'Staff & Trainers', 'Last Activity']);
                foreach ($rows as $row) {
                    fputcsv($output, array_map(fn ($value): string => Csv::safeCell((string) $value), [
                        $row['gym']->name, $row['gym']->owner?->name, $row['gym']->status, $row['branches'], $row['members'], $row['live_members'],
                        $row['memberships_sold'], $row['enquiries'], $row['collected'], $row['check_ins'], $row['staff'], $row['last_activity']?->format('Y-m-d'),
                    ]));
                }
                fclose($output);
            }, 'platform-statistics-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.statistics.index', [
            'rows' => $rows,
            'totals' => $totals,
            'monthly' => PlatformStats::monthly(),
            'filters' => $filters,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'sort' => $sort,
        ]);
    }
}
