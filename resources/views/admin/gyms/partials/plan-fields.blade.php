@php
    $planOptions = $plans->mapWithKeys(fn ($plan) => [$plan->id => $plan->name.' · ₹'.number_format($plan->price, 2).' · '.$plan->durationLabel()])->all();
@endphp
<x-form.select name="platform_plan_id" label="Plan" :options="$planOptions" :placeholder="($optional ?? false) ? 'No plan for now' : 'Select plan'" :required="! ($optional ?? false)" />
<x-form.input name="starts_on" label="Starts On" type="date" :value="$nextStart->toDateString()" hint="Renewals start the day after the current plan ends." />
<x-form.input name="ends_on" label="Ends On" type="date" hint="Leave empty for one plan period." />
<x-form.input name="amount" label="Amount Paid (₹)" type="number" step="0.01" min="0" hint="Leave empty for the plan price." />
<x-form.select name="payment_mode" label="Payment Mode" :options="\App\Models\PlatformSubscription::PAYMENT_MODES" placeholder="Not paid yet" />
<x-form.input name="reference" label="Payment Reference" maxlength="100" />
@if ($plans->isEmpty())
    <p class="text-sm text-amber-700 sm:col-span-2 xl:col-span-3">No software plans yet. <a href="{{ route('admin.platform-plans.index') }}" class="font-medium underline">Add a plan</a> first.</p>
@endif
