<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\AttendanceReportRequest;
use App\Models\Enquiry;
use App\Models\MemberAttendance;
use App\Models\User;
use App\Support\AttendanceReports;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\StaffAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceReportController extends Controller
{
    public function team(AttendanceReportRequest $request, BranchContext $branches): View|StreamedResponse
    {
        $report = new AttendanceReports($request->validated(), $branches);
        $query = $request->filled('report') ? $report->team() : null;
        if ($request->routeIs('*.team-export')) {
            abort_unless($query, 422, 'Choose a report first.');

            return $this->csv('team-attendance', ['Name', 'Fitness center', 'Checkin time', 'Checkout time'], (clone $query)->orderBy('id')->lazy(), function ($attendance) use ($request): array {
                $person = match ($request->input('report')) {
                    'staff_attendance' => $attendance->user?->name,
                    'trainer_attendance' => $attendance->trainer?->name,
                    default => $attendance->member?->customer_name,
                };

                return [$person, $attendance->branch?->name, $attendance->checked_in_at, $attendance->checked_out_at];
            });
        }
        $type = $report->get('report');
        $entities = collect();
        if ($type === 'multi_gym_attendance') {
            $entities = $report->members()->whereHas('attendances')->orderBy('customer_first_name')->get()->mapWithKeys(fn (Enquiry $member): array => [$member->id => $member->customer_name]);
        } elseif ($type) {
            $entities = User::query()->where('gym_id', $branches->gymOrFail()->id)
                ->whereHas($type === 'staff_attendance' ? 'staffProfile.branches' : 'trainerProfile.branch', fn (Builder $branch) => $branch->whereIn('branches.id', $branches->inScope()->pluck('id')->all()))
                ->orderBy('name')->pluck('name', 'id');
        }

        return view('gym.attendance-reports.team', [
            'filter' => $report, 'entities' => $entities, 'selectedBranch' => $branches->selected(),
            'insights' => $this->teamInsights($request, $branches),
            'total' => $query ? (clone $query)->count() : 0,
            'missed' => $query ? (clone $query)->whereNull('checked_out_at')->where('checked_in_at', '<', today())->count() : 0,
            'attendances' => $query?->orderByDesc('checked_in_at')->orderByDesc('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function clients(AttendanceReportRequest $request, BranchContext $branches): View|StreamedResponse
    {
        $report = new AttendanceReports($request->validated(), $branches);
        $query = $report->clients();
        if ($request->routeIs('*.clients-export')) {
            return $this->csv('client-attendance', ['Customer Name', 'Fitness center', 'Checkin time', 'Checkout time', 'Checkin Count', 'Subscription Status', 'Membership Plan Name'], $query->lazy(200), function (Enquiry $member): array {
                $visit = $member->attendances->first();
                $subscription = $member->subscriptions->firstWhere('status', 'active') ?? $member->subscriptions->first();

                return [$member->customer_name, $visit?->branch?->name ?? $member->branch?->name, $visit?->checked_in_at, $visit?->checked_out_at, $member->checkin_count, $subscription?->status ?? 'No subscription', $subscription?->plan_name];
            });
        }

        return view('gym.attendance-reports.clients', [
            'filter' => $report, 'members' => $query->paginate(25)->withQueryString(),
            'selectedBranch' => $branches->selected(),
            'leaderboard' => $request->routeIs('*.leaderboard'),
            'plans' => $branches->availableIn($branches->gymOrFail()->membershipPlans())->orderBy('name')->get(),
        ]);
    }

    /**
     * Total and missed check outs of trainers and staff in the chosen range, for the report types the user may see.
     *
     * @return array<string, int>
     */
    private function teamInsights(AttendanceReportRequest $request, BranchContext $branches): array
    {
        $access = app(StaffAccess::class);
        $insights = [];

        foreach (['trainer_attendance' => ['Trainer', 'trainers.view'], 'staff_attendance' => ['Staff', 'staff.view']] as $type => [$label, $permission]) {
            if ($access->isStaff() && ! $access->has($permission)) {
                continue;
            }

            $query = (new AttendanceReports([...$request->validated(), 'report' => $type, 'entity' => null], $branches))->team();
            $insights["Total {$label} Attendance"] = (clone $query)->count();
            $insights["Missed {$label} Attendance"] = (clone $query)->whereNull('checked_out_at')->where('checked_in_at', '<', today())->count();
        }

        return $insights;
    }

    public function destroy(MemberAttendance $attendance, BranchContext $branches): RedirectResponse
    {
        $report = new AttendanceReports([], $branches);
        abort_unless($branches->inScope()->contains('id', $attendance->branch_id)
            && $report->members()->whereKey($attendance->enquiry_id)->exists(), 404);
        $attendance->delete();

        return back()->with('status', 'Attendance deleted.');
    }

    /** @param iterable<mixed> $rows
     * @param  list<string>  $headers
     */
    private function csv(string $name, array $headers, iterable $rows, callable $format): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $format): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, $headers, escape: '');
            foreach ($rows as $row) {
                fputcsv($stream, array_map(Csv::safeCell(...), $format($row)), escape: '');
            }
            fclose($stream);
        }, $name.'-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
