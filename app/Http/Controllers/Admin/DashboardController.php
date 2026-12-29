<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\PlatformSubscription;
use App\Support\GymFigures;
use App\Support\PlatformStats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the super admin dashboard: the platform's gyms, members, money and software plans at a glance.
     */
    public function __invoke(): View
    {
        $monthStart = today()->startOfMonth();
        $branchIds = Branch::query()->pluck('id')->all();
        $recent = Gym::query()->with(['owner:id,name', 'latestPlatformSubscription'])->withCount('branches')->latest('id')->limit(6)->get();

        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'Gyms', 'value' => number_format(Gym::query()->count()), 'note' => Gym::query()->where('status', 'suspended')->count().' suspended', 'icon' => 'building', 'tone' => 'indigo', 'url' => route('admin.gyms.index')],
                ['label' => 'Branches', 'value' => number_format(count($branchIds)), 'note' => Branch::query()->where('is_active', false)->count().' closed', 'icon' => 'home', 'tone' => 'emerald', 'url' => route('admin.branches.index')],
                ['label' => 'Live Members', 'value' => number_format(Enquiry::query()->active()->whereHas('subscriptions', fn (Builder $query) => $query->active())->count()), 'note' => number_format(Enquiry::query()->members()->count()).' members in all', 'icon' => 'users', 'tone' => 'sky', 'url' => route('admin.statistics.index')],
                ['label' => 'Gyms Collected This Month', 'value' => '₹'.number_format((new GymFigures($branchIds))->collected($monthStart, today())->sum(), 2), 'note' => 'payments less refunds', 'icon' => 'credit-card', 'tone' => 'emerald', 'url' => route('admin.statistics.index')],
                ['label' => 'Software Revenue This Month', 'value' => '₹'.number_format((float) PlatformSubscription::query()->whereNull('cancelled_at')->where('created_at', '>=', $monthStart)->sum('amount'), 2), 'note' => 'plans sold this month', 'icon' => 'chart', 'tone' => 'indigo', 'url' => route('admin.platform-subscriptions.index')],
                ['label' => 'Plans Running', 'value' => number_format(Gym::query()->whereHas('platformSubscriptions', fn (Builder $query) => $query->current())->count()), 'note' => PlatformSubscription::query()->withStatus('expiring')->count().' expiring in '.PlatformSubscription::EXPIRING_DAYS.' days', 'icon' => 'shield', 'tone' => 'sky', 'url' => route('admin.platform-subscriptions.index', ['status' => 'expiring'])],
                ['label' => 'Without a Running Plan', 'value' => number_format(Gym::query()->whereDoesntHave('platformSubscriptions', fn (Builder $query) => $query->current())->count()), 'note' => 'expired or never sold', 'icon' => 'clock', 'tone' => 'amber', 'url' => route('admin.gyms.index', ['plan' => 'expired'])],
                ['label' => 'New Gyms This Month', 'value' => number_format(Gym::query()->where('created_at', '>=', $monthStart)->count()), 'note' => 'registered since '.$monthStart->format('d M'), 'icon' => 'heart', 'tone' => 'amber', 'url' => route('admin.gyms.index')],
            ],
            'monthly' => PlatformStats::monthly(6),
            'recentGyms' => $recent,
            'recentFigures' => PlatformStats::perGym($recent->pluck('id')),
            'expiring' => PlatformSubscription::query()->withStatus('expiring')->with('gym:id,name')->orderBy('ends_on')->limit(8)->get(),
        ]);
    }
}
