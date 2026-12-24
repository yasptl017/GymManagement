<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Support\AppointmentOptions;
use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use App\Support\GymDashboard;
use App\Support\StaffAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The gym dashboard: shortcuts, today's figures, follow-ups, appointments, batches and traffic
     * for the selected branch, or all branches.
     */
    public function __invoke(Request $request, BranchContext $branchContext, StaffAccess $access): View
    {
        $gym = $branchContext->gymOrFail();
        $user = $request->user();
        $isOwner = $user->hasRole(UserRole::GymOwner);
        $employeeIds = $branchContext->employees()->pluck('id')->all();

        $filters = $request->validate([
            'range' => ['nullable', Rule::in(array_keys(GymDashboard::RANGES))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'staff' => ['nullable', 'integer', Rule::in($employeeIds)],
            'payment_type' => ['nullable', Rule::in(EnquiryOptions::keys('followup_type'))],
            'followup_type' => ['nullable', Rule::in(EnquiryOptions::keys('followup_type'))],
            'convertibility' => ['nullable', Rule::in(EnquiryOptions::keys('convertibility'))],
            'appointment_status' => ['nullable', Rule::in(AppointmentOptions::keys('status'))],
            'appointment_purpose' => ['nullable', Rule::in(AppointmentOptions::keys('purpose'))],
            'batch_range' => ['nullable', Rule::in(array_keys(GymDashboard::BATCH_RANGES))],
            'batch_from' => ['nullable', 'date_format:Y-m-d'],
            'batch_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:batch_from'],
        ]);

        $range = $filters['range'] ?? 'today';
        [$from, $to] = GymDashboard::range(GymDashboard::RANGES, $range, $filters['from'] ?? null, $filters['to'] ?? null);
        $batchRange = $filters['batch_range'] ?? 'today';
        [$batchFrom, $batchTo] = GymDashboard::range(GymDashboard::BATCH_RANGES, $batchRange, $filters['batch_from'] ?? null, $filters['batch_to'] ?? null);

        // Staff see their own follow-ups and appointments; the owner sees everyone's, or one staff member's.
        $staffId = $isOwner ? (isset($filters['staff']) ? (int) $filters['staff'] : null) : $user->id;
        $dashboard = new GymDashboard($branchContext);
        $can = fn (string $route, array $parameters = []): bool => $access->allows($route, $parameters);

        return view('gym.dashboard', [
            'gym' => $gym,
            'selectedBranch' => $branchContext->selected(),
            'isOwner' => $isOwner,
            'can' => $can,
            'showsMoney' => $can('gym.accounts.registers.index', ['register' => 'receipt-register']),
            'filters' => $filters,
            'range' => $range,
            'from' => $from,
            'to' => $to,
            'batchRange' => $batchRange,
            'batchFrom' => $batchFrom,
            'batchTo' => $batchTo,
            'employees' => $branchContext->employees(),
            'cards' => $dashboard->cards(),
            'present' => $dashboard->presentAnalysis(),
            'traffic' => $dashboard->traffic(),
            'expected' => $dashboard->expectedPayments($from, $to, $staffId, $filters['payment_type'] ?? null),
            'followUps' => $dashboard->followUps($from, $to, $staffId, $filters['followup_type'] ?? null, $filters['convertibility'] ?? null),
            'appointments' => $dashboard->appointments($from, $to, $staffId, $filters['appointment_status'] ?? null, $filters['appointment_purpose'] ?? null),
            'batches' => $dashboard->batches($batchFrom, $batchTo),
            'liveTrainers' => $dashboard->liveTrainers(),
            'expiredSubscriptions' => $dashboard->expiredSubscriptions(),
            'upcomingRenewals' => $dashboard->upcomingRenewals(),
            'birthdays' => $dashboard->birthdays(),
            'anniversaries' => $dashboard->anniversaries(),
        ]);
    }
}
