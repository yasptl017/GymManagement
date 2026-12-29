<?php

namespace App\Support;

use App\Models\Gym;
use App\Models\PlatformPlan;
use App\Models\PlatformSubscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Selling software plans to gyms: the form rules and the period a sale covers.
 */
class PlatformSubscriptions
{
    /**
     * Rules for assigning or renewing a plan; the plan is optional where assigning one is optional.
     *
     * @return array<string, mixed>
     */
    public static function rules(bool $required = true): array
    {
        return [
            'platform_plan_id' => [$required ? 'required' : 'nullable', 'integer', Rule::exists('platform_plans', 'id')],
            'starts_on' => ['nullable', 'required_with:platform_plan_id', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'payment_mode' => ['nullable', Rule::in(array_keys(PlatformSubscription::PAYMENT_MODES))],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * The day a renewal starts: the day after the gym's latest plan ends, or today when it has already ended.
     */
    public static function nextStart(Gym $gym): Carbon
    {
        $latest = $gym->latestPlatformSubscription()->first();

        return $latest !== null && $latest->ends_on->gte(today()) ? $latest->ends_on->copy()->addDay() : today();
    }

    /**
     * Sell the plan to the gym for one plan period from the start date, unless an end date is given.
     *
     * @param  array{starts_on?: ?string, ends_on?: ?string, amount?: mixed, payment_mode?: ?string, reference?: ?string, notes?: ?string}  $data
     */
    public static function assign(Gym $gym, PlatformPlan $plan, array $data, ?User $by): PlatformSubscription
    {
        $start = filled($data['starts_on'] ?? null) ? Carbon::parse($data['starts_on']) : self::nextStart($gym);
        $end = filled($data['ends_on'] ?? null) ? Carbon::parse($data['ends_on']) : $start->copy()->addMonthsNoOverflow($plan->duration_months)->subDay();

        $subscription = $gym->platformSubscriptions()->make([
            'plan_name' => $plan->name,
            'max_branches' => $plan->max_branches,
            'max_members' => $plan->max_members,
            'starts_on' => $start,
            'ends_on' => $end,
            'amount' => filled($data['amount'] ?? null) ? $data['amount'] : $plan->price,
            'payment_mode' => $data['payment_mode'] ?? null,
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
        $subscription->platform_plan_id = $plan->id;
        $subscription->created_by = $by?->id;
        $subscription->save();

        return $subscription;
    }
}
