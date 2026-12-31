<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Jobs\SendSubscriptionReceipt;
use App\Models\AccountReceipt;
use App\Models\ComboOffer;
use App\Models\Enquiry;
use App\Models\MembershipPlan;
use App\Models\Subscription;
use App\Support\AccountOptions;
use App\Support\AccountRegisters;
use App\Support\BranchContext;
use App\Support\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Assign Combo Offer from the member profile: one subscription per plan of the offer, all starting
 * on the same day, with the amount received paid towards them in order.
 */
class MemberComboController extends Controller
{
    public function store(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        abort_if(app(StaffAccess::class)->isStaff() && ! app(StaffAccess::class)->has('subscriptions.billing'), 403);
        abort_if($member->deactivated_at !== null, 422, 'Activate the member before assigning a combo offer.');
        $gym = $context->gymOrFail();

        $data = $request->validate([
            'combo_offer_id' => ['required', 'integer', Rule::exists('combo_offers', 'id')->where('gym_id', $gym->id)->where(fn ($query) => $query->whereNull('branch_id')->orWhere('branch_id', $member->branch_id))->whereNull('deactivated_at')],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'received_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
            'payment_mode' => ['required_with:received_amount', 'nullable', Rule::in(array_keys(AccountOptions::PAYMENT_MODES))],
        ]);

        $combo = ComboOffer::query()->with('membershipPlans')->findOrFail($data['combo_offer_id']);
        abort_if($combo->membershipPlans->isEmpty(), 422, 'This combo offer has no membership plans.');

        $received = round((float) ($data['received_amount'] ?? 0), 2);
        $total = (float) $combo->total_price;
        if ($received > $total) {
            return back()->withErrors(['received_amount' => 'The amount received cannot be more than the combo total of '.number_format($total, 2).'.']);
        }

        $subscriptionIds = [];
        $count = DB::transaction(function () use ($combo, $member, $data, $received, $request, &$subscriptionIds): int {
            $start = Carbon::parse($data['start_date']);
            $hadMembership = $member->subscriptions()->exists();
            $remaining = $received;

            foreach ($combo->membershipPlans as $plan) {
                /** @var MembershipPlan $plan */
                $price = (float) $plan->total_price;
                $paid = round(min($price, $remaining), 2);
                $remaining = round($remaining - $paid, 2);

                $subscription = new Subscription([
                    'plan_name' => $plan->name,
                    'invoice_date' => today()->toDateString(),
                    'start_date' => $start->toDateString(),
                    'end_date' => $plan->endsOn($start)->toDateString(),
                    'total_price' => $price,
                    'paid_amount' => $paid,
                    'payment_status' => $paid >= $price ? 'paid' : 'pending',
                    'is_renewal' => $hadMembership,
                ]);
                $subscription->branch_id = $member->branch_id;
                $subscription->enquiry_id = $member->id;
                $subscription->membership_plan_id = $plan->id;
                $subscription->created_by = $request->user()->id;
                $subscription->account_data = ['combo_offer_id' => $combo->id, 'combo_offer' => $combo->name];
                $subscription->save();
                $subscriptionIds[] = $subscription->id;

                if ($paid > 0) {
                    $subscription->load(['member.clientRep', 'member.assignedTrainer', 'membershipPlan']);
                    $receipt = new AccountReceipt(['paid_on' => today()->toDateString(), 'amount' => $paid, 'payment_mode' => $data['payment_mode'], 'note' => 'Combo offer: '.$combo->name]);
                    $receipt->branch_id = $subscription->branch_id;
                    $receipt->subscription_id = $subscription->id;
                    $receipt->created_by = $request->user()->id;
                    $receipt->kind = 'payment';
                    $receipt->data = AccountRegisters::subscriptionValues($subscription);
                    $receipt->save();
                }
            }

            $member->forceFill(['status' => 'converted'])->save();

            return $combo->membershipPlans->count();
        });

        foreach ($subscriptionIds as $subscriptionId) {
            SendSubscriptionReceipt::dispatchAfterResponse($subscriptionId, $request->user()->id);
        }

        return redirect()->route('gym.members.show', [$member, 'tab' => 'subscriptions'])
            ->with('status', "{$combo->name} assigned: {$count} ".str('subscription')->plural($count).' added.');
    }
}
