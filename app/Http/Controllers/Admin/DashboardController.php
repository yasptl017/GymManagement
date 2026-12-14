<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoGyms;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the super admin dashboard.
     */
    public function __invoke(): View
    {
        $gyms = DemoGyms::all();

        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'Registered Gyms', 'value' => $gyms->where('type', 'Gym')->count(), 'icon' => 'building', 'tone' => 'indigo'],
                ['label' => 'Fitness Centers', 'value' => $gyms->where('type', 'Fitness Center')->count(), 'icon' => 'heart', 'tone' => 'emerald'],
                ['label' => 'Total Members', 'value' => number_format($gyms->sum('members')), 'icon' => 'users', 'tone' => 'sky'],
                ['label' => 'Pending Approvals', 'value' => $gyms->where('status', 'pending')->count(), 'icon' => 'clock', 'tone' => 'amber'],
            ],
            'recentGyms' => $gyms->take(5),
        ]);
    }
}
