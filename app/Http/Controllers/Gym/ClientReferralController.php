<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ClientReferralController extends Controller
{
    /**
     * List clients who were referred, created within the chosen dates (the last 30 days by default).
     */
    public function __invoke(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : today()->subDays(30);
        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : today();

        $referrals = Enquiry::query()
            ->whereIn('branch_id', $branchContext->inScope()->pluck('id'))
            ->active()
            ->referred()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->with(['referredBy', 'branch'])
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('gym.members.referrals', [
            'referrals' => $referrals,
            'from' => $from,
            'to' => $to,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }
}
