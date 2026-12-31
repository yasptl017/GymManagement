<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreQuickBillingRequest;
use App\Jobs\SendSubscriptionReceipt;
use App\Models\AccountReceipt;
use App\Models\Batch;
use App\Models\Enquiry;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Support\AccountRegisters;
use App\Support\BranchContext;
use App\Support\MembershipPlanOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Quick Billing: sell a membership plan to a client and record the first payment.
 */
class QuickBillingController extends Controller
{
    /**
     * Show the Quick Billing form, for a chosen client when one is passed as ?member=CODE.
     */
    public function create(Request $request, BranchContext $branchContext): View
    {
        $gym = $branchContext->gymOrFail();
        $branches = $branchContext->branches();
        $memberCode = $request->string('member')->trim()->toString();
        $plans = $branchContext->availableIn($gym->membershipPlans())->active()->orderBy('app_sequence')->orderBy('name')->get();
        $kind = in_array($request->query('kind'), ['pt', 'trial'], true) ? (string) $request->query('kind') : null;
        $kindPlans = match ($kind) {
            'pt' => $plans->filter(fn (MembershipPlan $plan): bool => in_array(MembershipPlanOptions::PersonalTrainingCategory, $plan->categories ?? [], true))->values(),
            'trial' => $plans->where('is_free_trial', true)->values(),
            default => $plans,
        };
        $planId = $request->integer('plan');

        return view('gym.billing.create', [
            'values' => [
                'client_type' => $memberCode !== '' ? 'existing' : 'new',
                'member_code' => $memberCode,
                'branch_id' => $branchContext->selected()?->id ?? ($branches->count() === 1 ? $branches->first()->id : null),
                'country_code' => '+91',
                'alternate_country_code' => '+91',
                'client_rep_id' => $request->user()->id,
                'bill_rep_id' => $request->user()->id,
                'source_promotion' => 'unknown',
                'start_date' => today()->toDateString(),
                'invoice_date' => today()->toDateString(),
                'receipt_date' => today()->toDateString(),
                'payment_mode' => 'CH',
                'membership_plan_id' => $plans->contains('id', $planId) ? $planId : null,
            ],
            'plans' => $kindPlans->isEmpty() ? $plans : $kindPlans,
            'planNotice' => match (true) {
                $kind === null => null,
                $kindPlans->isEmpty() => $kind === 'pt' ? 'No plan offers Personal Training / Nutrition yet, so all plans are listed.' : 'No free trial plan exists yet, so all plans are listed.',
                default => $kind === 'pt' ? 'Showing Personal Training plans.' : 'Showing free trial plans.',
            },
            'branches' => $branches,
            'employees' => $branchContext->employees(),
            'trainers' => $branchContext->trainers(),
            'batches' => Batch::query()->whereIn('branch_id', $branches->pluck('id'))->active()->with('branch:id,name')->orderBy('name')->get(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Assign the plan, add the member first when they are new, and record the amount received.
     */
    public function store(StoreQuickBillingRequest $request): RedirectResponse
    {
        $subscription = DB::transaction(function () use ($request): Subscription {
            $member = $request->validated('client_type') === 'existing'
                ? $request->member()
                : $this->addMember($request);

            $plan = $request->plan();
            $price = $request->sellingPrice();
            $received = (float) ($request->validated('received_amount') ?? 0);
            $hadMembership = $member->subscriptions()->exists();

            $subscription = new Subscription([
                'plan_name' => $plan->name,
                'invoice_date' => $request->validated('invoice_date'),
                'start_date' => $request->validated('start_date'),
                'end_date' => $request->endDate()->toDateString(),
                'total_price' => $price,
                'paid_amount' => $received,
                'payment_status' => $received >= $price ? 'paid' : 'pending',
                'is_renewal' => $hadMembership,
            ]);
            $subscription->branch_id = $member->branch_id;
            $subscription->enquiry_id = $member->id;
            $subscription->membership_plan_id = $plan->id;
            $subscription->created_by = $request->integer('bill_rep_id');
            $subscription->account_data = array_filter([
                'tax_amount' => $request->filled('tax_amount') ? round((float) $request->validated('tax_amount'), 2) : null,
                'balance_due_date' => $received < $price ? $request->validated('balance_due_date') : null,
                'sessions' => $request->filled('sessions') ? $request->integer('sessions') : null,
                'is_trial' => $plan->is_free_trial ?: null,
                'note' => $request->validated('note'),
            ], fn (mixed $value): bool => $value !== null);
            $subscription->save();

            if ($hadMembership) {
                $member->subscriptions()->whereKeyNot($subscription->id)->whereNull('renewed_at')
                    ->whereDate('end_date', '<', $subscription->start_date)->update(['renewed_at' => now()]);
            }

            if ($received > 0) {
                $subscription->load(['member.clientRep', 'member.assignedTrainer', 'membershipPlan']);
                $receipt = new AccountReceipt([
                    'paid_on' => $request->validated('receipt_date'),
                    'amount' => $received,
                    'payment_mode' => $request->validated('payment_mode'),
                    'note' => $request->validated('note'),
                ]);
                $receipt->branch_id = $subscription->branch_id;
                $receipt->subscription_id = $subscription->id;
                $receipt->created_by = $request->user()->id;
                $receipt->kind = 'payment';
                $receipt->data = AccountRegisters::subscriptionValues($subscription);
                $receipt->save();
            }

            $member->forceFill(array_filter([
                'status' => 'converted',
                'assigned_trainer_id' => $request->validated('trainer_id'),
                'batch_id' => $request->validated('batch_id'),
            ], fn (mixed $value): bool => $value !== null))->save();

            return $subscription;
        });

        SendSubscriptionReceipt::dispatchAfterResponse($subscription->id, $request->user()->id);

        return redirect()
            ->route('gym.accounts.subscriptions.show', $subscription)
            ->with('status', "{$subscription->plan_name} assigned to {$subscription->member->customer_name}. Bill {$subscription->invoice_number} saved.");
    }

    private function addMember(StoreQuickBillingRequest $request): Enquiry
    {
        $member = new Enquiry($request->memberAttributes());
        $member->branch_id = $request->integer('branch_id');
        $member->created_by = $request->user()->id;
        $member->status = 'open';
        $member->save();

        return $member;
    }
}
