<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Support\BranchContext;
use App\Support\GymAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Every top-bar notification of today, and marking them as read.
 */
class GymAlertController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $context->gymOrFail();

        return view('gym.alerts.index', [
            'alerts' => GymAlerts::for($context, $request->user()),
            'readAt' => $request->user()->notifications_read_at,
            'selectedBranch' => $context->selected(),
        ]);
    }

    public function markRead(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['notifications_read_at' => now()])->save();

        return back()->with('status', 'All notifications marked as read.');
    }
}
