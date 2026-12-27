<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Subscription;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Members whose home fitness center is another branch of the gym, with their session balance,
 * so the front desk can find a visiting member by phone number.
 */
class OtherBranchMemberController extends Controller
{
    public function __invoke(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', Rule::in(['active', 'pending', 'expired', 'about_to_expire', 'retained', 'used'])],
            'payment_status' => ['nullable', Rule::in(['paid', 'pending'])],
            'bounced' => ['nullable', 'boolean'],
        ]);
        $status = $validated['status'] ?? null;
        $paymentStatus = $validated['payment_status'] ?? null;
        $search = preg_replace('/\D+/', '', (string) ($validated['search'] ?? ''));
        $selectedBranch = $branchContext->selected();

        $members = Enquiry::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->whereNotIn('branch_id', $branchContext->inScope()->pluck('id'))
            ->active()
            ->members()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('mobile', 'like', "%{$search}%")
                ->orWhere('alternate_mobile', 'like', "%{$search}%")))
            ->when($status || $paymentStatus || ($validated['bounced'] ?? false), fn (Builder $query) => $query->whereHas('subscriptions', function (Builder $subscriptions) use ($status, $paymentStatus, $validated): void {
                $subscriptions->whereNull('cancelled_at')->whereNull('archived_at')
                    ->when($status, fn (Builder $query, string $status) => $query->{str($status)->camel()->toString()}())
                    ->when($paymentStatus, fn (Builder $query, string $paymentStatus) => $query->where('payment_status', $paymentStatus))
                    ->when($validated['bounced'] ?? false, fn (Builder $query) => $query->where('is_bounced', true));
            }))
            ->with([
                'branch',
                'subscriptions' => fn ($query) => $query->active()
                    ->with('membershipPlan:id,session_count')
                    ->withCount(['accountSessions as consumed_sessions' => fn (Builder $query) => $query->whereNull('deleted_at')->where('attended', true)]),
            ])
            ->orderBy('customer_first_name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $members->getCollection()->each(function (Enquiry $member): void {
            $total = (int) $member->subscriptions->sum(fn (Subscription $subscription): int => (int) $subscription->membershipPlan?->session_count);
            $consumed = (int) $member->subscriptions->sum('consumed_sessions');

            $member->setAttribute('session_totals', ['total' => $total, 'consumed' => $consumed, 'pending' => max(0, $total - $consumed)]);
        });

        return view('gym.members.other-branch', [
            'members' => $members,
            'search' => $validated['search'] ?? '',
            'filters' => $validated,
            'selectedBranch' => $selectedBranch,
        ]);
    }
}
