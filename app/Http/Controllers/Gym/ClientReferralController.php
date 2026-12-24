<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ClientReferralController extends Controller
{
    /**
     * List clients who were referred, created within the chosen dates (the last 30 days by default),
     * optionally matching a mobile number or email.
     */
    public function __invoke(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim($validated['search'] ?? '');

        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : today()->subDays(30);
        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : today();

        $referrals = Enquiry::query()
            ->whereIn('branch_id', $branchContext->inScope()->pluck('id'))
            ->active()
            ->referred()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('mobile', 'like', "%{$search}%")
                ->orWhere('alternate_mobile', 'like', "%{$search}%")
                ->orWhere('customer_email', 'like', "%{$search}%")))
            ->with(['referredBy', 'branch'])
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        // Member Id holds the referring client's code: show who that is.
        $referrerIds = $referrals->getCollection()
            ->map(fn (Enquiry $referral): ?int => filled($referral->referred_member_code) ? Enquiry::idFromCode($referral->referred_member_code) : null)
            ->filter()
            ->unique();

        $referringClients = Enquiry::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->whereKey($referrerIds)
            ->withExists('subscriptions')
            ->get()
            ->keyBy('id');

        return view('gym.members.referrals', [
            'referrals' => $referrals,
            'referringClients' => $referringClients,
            'search' => $search,
            'from' => $from,
            'to' => $to,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }
}
