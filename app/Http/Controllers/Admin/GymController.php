<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use App\Models\MessagingAccount;
use App\Models\PlatformPlan;
use App\Models\PlatformSubscription;
use App\Models\User;
use App\Support\Csv;
use App\Support\GymFigures;
use App\Support\PlatformStats;
use App\Support\PlatformSubscriptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GymController extends Controller
{
    /** @var array<string, string> */
    public const array PLAN_FILTERS = ['active' => 'Plan running', 'expiring' => 'Expiring soon', 'expired' => 'Plan expired', 'none' => 'No plan'];

    /** @var array<string, string> */
    public const array TYPES = ['main' => 'Main gyms', 'private' => 'Private branches'];

    /**
     * Every gym on the platform with its owner, branches, members and software plan.
     */
    public function index(Request $request): View|StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Gym::STATUSES))],
            'plan' => ['nullable', Rule::in(array_keys(self::PLAN_FILTERS))],
            'type' => ['nullable', Rule::in(array_keys(self::TYPES))],
            'export' => ['nullable', 'boolean'],
        ]);
        $gyms = $this->filtered($filters)->with(['owner:id,name,email', 'parentGym:id,name', 'latestPlatformSubscription', 'branches:id,gym_id,name,city'])->withCount('branches')->latest('id');

        if ($request->boolean('export')) {
            return $this->export($gyms->get());
        }

        $page = $gyms->paginate(25)->withQueryString();

        return view('admin.gyms.index', [
            'gyms' => $page,
            'figures' => PlatformStats::perGym($page->getCollection()->pluck('id')),
            'filters' => $filters,
            'counts' => [
                'all' => Gym::query()->count(),
                'active' => Gym::query()->where('status', 'active')->count(),
                'suspended' => Gym::query()->where('status', 'suspended')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.gyms.create', ['plans' => PlatformPlan::query()->where('is_active', true)->orderBy('price')->get()]);
    }

    /**
     * Register a gym: its owner's login, the gym, its first branch and, optionally, a software plan.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['owner_email' => is_string($request->input('owner_email')) ? strtolower(trim($request->input('owner_email'))) : $request->input('owner_email')]);
        $data = $request->validate([
            'gym_name' => ['required', 'string', 'max:200'],
            'gym_email' => ['nullable', 'email', 'max:255'],
            'gym_phone' => ['nullable', 'string', 'max:32'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner_password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'branch_name' => ['required', 'string', 'max:200'],
            'branch_city' => ['nullable', 'string', 'max:200'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
            ...PlatformSubscriptions::rules(required: false),
        ]);

        $gym = DB::transaction(function () use ($data, $request): Gym {
            $owner = new User(['name' => $data['owner_name'], 'email' => $data['owner_email'], 'password' => $data['owner_password']]);
            $owner->forceFill(['role' => UserRole::GymOwner])->save();

            $gym = new Gym(['name' => $data['gym_name'], 'email' => $data['gym_email'] ?? $data['owner_email'], 'phone' => $data['gym_phone'] ?? null, 'admin_notes' => $data['admin_notes'] ?? null]);
            $gym->owner_id = $owner->id;
            $gym->save();

            $branch = new Branch(['name' => $data['branch_name'], 'city' => $data['branch_city'] ?? '', 'phone' => $data['gym_phone'] ?? null, 'is_active' => true]);
            $branch->gym()->associate($gym)->save();

            if (filled($data['platform_plan_id'] ?? null)) {
                PlatformSubscriptions::assign($gym, PlatformPlan::query()->findOrFail($data['platform_plan_id']), $data, $request->user());
            }

            return $gym;
        });

        return redirect()->route('admin.gyms.show', $gym)->with('status', "{$gym->name} registered. The owner signs in with {$data['owner_email']}.");
    }

    /**
     * One gym: its figures, branches, people, software plans and account actions.
     */
    public function show(Gym $gym): View
    {
        $gym->load(['owner', 'parentGym:id,name', 'privateBranchGyms:id,parent_gym_id,name,status', 'platformSubscriptions.creator:id,name', 'currentPlatformSubscription']);
        $branches = $gym->branches()->with('loginUser:id,email')->orderBy('name')->get();
        $branchIds = $branches->pluck('id')->all();
        $membersPerBranch = Enquiry::query()->whereIn('branch_id', $branchIds)->members()->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->toBase()->pluck('total', 'branch_id');

        return view('admin.gyms.show', [
            'gym' => $gym,
            'branches' => $branches,
            'membersPerBranch' => $membersPerBranch,
            'allTime' => PlatformStats::perGym(collect([$gym->id]))[$gym->id],
            'thisMonth' => PlatformStats::perGym(collect([$gym->id]), today()->startOfMonth(), today())[$gym->id],
            'balanceDue' => round((float) (new GymFigures($branchIds))->balanceDue()->sum(), 2),
            'people' => User::query()->where('gym_id', $gym->id)->orderBy('role')->orderBy('name')->get(['id', 'name', 'email', 'role']),
            'messaging' => MessagingAccount::query()->where('gym_id', $gym->id)->get(['provider', 'branch_id'])->map(fn (MessagingAccount $account): string => $account->provider)->unique()->values(),
            'plans' => PlatformPlan::query()->where('is_active', true)->orderBy('price')->get(),
            'nextStart' => PlatformSubscriptions::nextStart($gym),
            'canDelete' => ! Enquiry::query()->whereIn('branch_id', $branchIds)->exists() && $gym->privateBranchGyms->isEmpty(),
        ]);
    }

    public function edit(Gym $gym): View
    {
        return view('admin.gyms.edit', ['gym' => $gym->load('owner')]);
    }

    /**
     * Change the gym's details and its owner's name, email or password.
     */
    public function update(Request $request, Gym $gym): RedirectResponse
    {
        $owner = $gym->owner;
        $request->merge(['owner_email' => is_string($request->input('owner_email')) ? strtolower(trim($request->input('owner_email'))) : $request->input('owner_email')]);
        $data = $request->validate([
            'gym_name' => ['required', 'string', 'max:200'],
            'gym_email' => ['nullable', 'email', 'max:255'],
            'gym_phone' => ['nullable', 'string', 'max:32'],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($owner?->id)],
            'owner_password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        DB::transaction(function () use ($gym, $owner, $data): void {
            $gym->fill(['name' => $data['gym_name'], 'email' => $data['gym_email'] ?? null, 'phone' => $data['gym_phone'] ?? null, 'admin_notes' => $data['admin_notes'] ?? null])->save();
            $owner?->fill(['name' => $data['owner_name'], 'email' => $data['owner_email'], ...(filled($data['owner_password'] ?? null) ? ['password' => $data['owner_password']] : [])])->save();
        });

        return redirect()->route('admin.gyms.show', $gym)->with('status', "{$gym->name} saved.");
    }

    /**
     * Suspend the gym (its owner and staff are signed out and cannot sign in) or let it back in.
     */
    public function status(Request $request, Gym $gym): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'activate'])],
            'reason' => ['nullable', 'required_if:action,suspend', 'string', 'max:500'],
        ]);

        $gym->forceFill($data['action'] === 'suspend'
            ? ['status' => 'suspended', 'suspension_reason' => $data['reason'], 'suspended_at' => now()]
            : ['status' => 'active', 'suspension_reason' => null, 'suspended_at' => null])->save();

        return back()->with('status', $data['action'] === 'suspend' ? "{$gym->name} suspended. Its logins stop working." : "{$gym->name} is active again.");
    }

    /**
     * Delete a gym that has no clients yet, with its branches and logins. Typing the gym's name confirms it.
     */
    public function destroy(Request $request, Gym $gym): RedirectResponse
    {
        $request->validate(['confirm_name' => ['required', 'string', Rule::in([$gym->name])]], ['confirm_name.in' => 'Type the gym name exactly to delete it.']);
        abort_if(Enquiry::query()->whereIn('branch_id', $gym->branches()->select('id'))->exists(), 422, 'This gym has clients. Suspend it instead.');
        abort_if($gym->privateBranchGyms()->exists(), 422, 'Delete the private branches of this gym first.');

        DB::transaction(function () use ($gym): void {
            $ownerId = $gym->owner_id;
            $staffIds = User::query()->where('gym_id', $gym->id)->pluck('id');
            $gym->branches()->update(['login_user_id' => null]);
            $gym->delete();
            User::query()->whereKey($staffIds)->delete();
            User::query()->whereKey($ownerId)->where('role', UserRole::GymOwner->value)->delete();
        });

        return redirect()->route('admin.gyms.index')->with('status', "{$gym->name} deleted.");
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Gym>
     */
    private function filtered(array $filters): Builder
    {
        $search = trim($filters['search'] ?? '');

        return Gym::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")
                ->orWhereHas('owner', fn (Builder $owner) => $owner->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                ->orWhereHas('branches', fn (Builder $branch) => $branch->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%"))))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $type === 'private' ? $query->whereNotNull('parent_gym_id') : $query->whereNull('parent_gym_id'))
            ->when($filters['plan'] ?? null, fn (Builder $query, string $plan) => match ($plan) {
                'none' => $query->whereDoesntHave('platformSubscriptions', fn (Builder $query) => $query->whereNull('cancelled_at')),
                'expired' => $query->whereHas('platformSubscriptions', fn (Builder $query) => $query->whereNull('cancelled_at'))
                    ->whereDoesntHave('platformSubscriptions', fn (Builder $query) => $query->whereNull('cancelled_at')->whereDate('ends_on', '>=', today())),
                default => $query->whereHas('platformSubscriptions', fn (Builder $query) => $query->withStatus($plan)),
            });
    }

    /**
     * @param  iterable<int, Gym>  $gyms
     */
    private function export(iterable $gyms): StreamedResponse
    {
        $gyms = collect($gyms);
        $figures = PlatformStats::perGym($gyms->pluck('id'));

        return response()->streamDownload(function () use ($gyms, $figures): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Gym', 'Owner', 'Owner Email', 'Phone', 'Type', 'Status', 'Branches', 'Members', 'Live Members', 'Staff & Trainers', 'Collected (All Time)', 'Software Plan', 'Plan Ends', 'Registered']);
            foreach ($gyms as $gym) {
                $row = $figures[$gym->id];
                $plan = $gym->latestPlatformSubscription;
                fputcsv($output, array_map(fn ($value): string => Csv::safeCell((string) $value), [
                    $gym->name, $gym->owner?->name, $gym->owner?->email, $gym->phone, $gym->parent_gym_id ? 'Private branch of '.$gym->parentGym?->name : 'Main gym',
                    Gym::STATUSES[$gym->status] ?? $gym->status, $row['branches'], $row['members'], $row['live_members'], $row['staff'], $row['collected'],
                    $plan ? $plan->plan_name.' ('.PlatformSubscription::STATUSES[$plan->status()].')' : 'No plan', $plan?->ends_on->format('Y-m-d'), $gym->created_at?->format('Y-m-d'),
                ]));
            }
            fclose($output);
        }, 'gyms-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
