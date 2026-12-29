<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gym;
use App\Models\PlatformPlan;
use App\Models\PlatformSubscription;
use App\Support\Csv;
use App\Support\PlatformSubscriptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlatformSubscriptionController extends Controller
{
    /**
     * Every software plan sold, filtered by where it stands, the plan, the gym and when it was sold.
     */
    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(PlatformSubscription::STATUSES))],
            'platform_plan_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'export' => ['nullable', 'boolean'],
        ]);
        $search = trim($filters['search'] ?? '');
        $query = PlatformSubscription::query()
            ->with(['gym:id,name,status', 'creator:id,name'])
            ->when($search !== '', fn (Builder $query) => $query->whereHas('gym', fn (Builder $gym) => $gym->where('name', 'like', "%{$search}%")))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->withStatus($status))
            ->when($filters['platform_plan_id'] ?? null, fn (Builder $query, int $planId) => $query->where('platform_plan_id', $planId))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('id');

        if ($request->boolean('export')) {
            return $this->export($query->get());
        }

        return view('admin.platform-subscriptions.index', [
            'subscriptions' => (clone $query)->paginate(30)->withQueryString(),
            'total' => round((float) (clone $query)->whereNull('cancelled_at')->sum('amount'), 2),
            'filters' => $filters,
            'plans' => PlatformPlan::query()->orderBy('name')->pluck('name', 'id'),
            'counts' => collect(array_keys(PlatformSubscription::STATUSES))->mapWithKeys(fn (string $status): array => [$status => PlatformSubscription::query()->withStatus($status)->count()]),
        ]);
    }

    /**
     * Sell a plan to the gym, or renew it; the period follows on from the plan it has now.
     */
    public function store(Request $request, Gym $gym): RedirectResponse
    {
        $data = $request->validate(PlatformSubscriptions::rules());
        $subscription = PlatformSubscriptions::assign($gym, PlatformPlan::query()->findOrFail($data['platform_plan_id']), $data, $request->user());

        return back()->with('status', "{$subscription->plan_name} plan added for {$gym->name}, {$subscription->starts_on->format('d M Y')} to {$subscription->ends_on->format('d M Y')}.");
    }

    /**
     * Cancel a plan sold by mistake or refunded; it stops counting from now.
     */
    public function destroy(PlatformSubscription $platformSubscription): RedirectResponse
    {
        abort_if($platformSubscription->cancelled_at !== null, 422, 'This plan is already cancelled.');
        $platformSubscription->forceFill(['cancelled_at' => now()])->save();

        return back()->with('status', "{$platformSubscription->plan_name} plan cancelled.");
    }

    /**
     * @param  iterable<int, PlatformSubscription>  $subscriptions
     */
    private function export(iterable $subscriptions): StreamedResponse
    {
        return response()->streamDownload(function () use ($subscriptions): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Gym', 'Plan', 'Starts', 'Ends', 'Status', 'Amount', 'Payment Mode', 'Reference', 'Max Branches', 'Max Members', 'Sold On', 'Sold By']);
            foreach ($subscriptions as $subscription) {
                fputcsv($output, array_map(fn ($value): string => Csv::safeCell((string) $value), [
                    $subscription->gym?->name, $subscription->plan_name, $subscription->starts_on->format('Y-m-d'), $subscription->ends_on->format('Y-m-d'),
                    PlatformSubscription::STATUSES[$subscription->status()], $subscription->amount, PlatformSubscription::PAYMENT_MODES[$subscription->payment_mode] ?? '',
                    $subscription->reference, $subscription->max_branches ?? 'Unlimited', $subscription->max_members ?? 'Unlimited',
                    $subscription->created_at?->format('Y-m-d'), $subscription->creator?->name,
                ]));
            }
            fclose($output);
        }, 'software-subscriptions-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
