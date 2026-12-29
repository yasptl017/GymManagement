<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreCouponRequest;
use App\Models\Coupon;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    /**
     * List the gym's coupons, newest first, searchable by name or code.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'deactivated'])],
        ]);
        $search = trim($filters['search'] ?? '');

        $coupons = $branchContext->availableIn($branchContext->gymOrFail()->coupons())
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $status === 'active' ? $query->whereNull('deactivated_at') : $query->whereNotNull('deactivated_at'))
            ->with(['membershipPlan:id,name', 'branch:id,name'])
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('gym.coupons.index', ['coupons' => $coupons, 'filters' => $filters]);
    }

    /**
     * Show the Create Coupon form.
     */
    public function create(BranchContext $branchContext): View
    {
        return view('gym.coupons.create', [
            'coupon' => null,
            'values' => [],
            'membershipPlans' => $this->plans($branchContext),
        ]);
    }

    /**
     * Save a new coupon for the gym.
     */
    public function store(StoreCouponRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $coupon = $branchContext->gymOrFail()->coupons()->make($request->couponAttributes());
        $coupon->branch_id = $branchContext->branchIdFor($request);
        $coupon->created_by = $request->user()->id;
        $coupon->save();

        $message = "Coupon {$coupon->code} saved.";

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.coupons.index')->with('status', $message);
        }

        return redirect()->route('gym.coupons.create')->with('status', $message.' You can add the next coupon.');
    }

    /**
     * Show the Edit Coupon form.
     */
    public function edit(Coupon $coupon, BranchContext $branchContext): View
    {
        $coupon = $this->find($coupon, $branchContext);

        return view('gym.coupons.create', [
            'coupon' => $coupon,
            'values' => collect($coupon->only($coupon->getFillable()))
                ->map(fn (mixed $value): mixed => $value instanceof Carbon ? $value->toDateString() : $value)
                ->all(),
            'membershipPlans' => $this->plans($branchContext),
        ]);
    }

    /**
     * Save changes to a coupon. Coupons already redeemed keep the discount they gave.
     */
    public function update(StoreCouponRequest $request, Coupon $coupon, BranchContext $branchContext): RedirectResponse
    {
        $coupon = $this->find($coupon, $branchContext);
        $coupon->fill($request->couponAttributes());
        $coupon->branch_id = $branchContext->branchIdFor($request, $coupon);
        $coupon->save();

        return redirect()->route('gym.coupons.index')->with('status', "Coupon {$coupon->code} updated.");
    }

    /**
     * Activate or deactivate the ticked coupons. A deactivated coupon can no longer be redeemed.
     */
    public function bulk(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one coupon first.']);

        $coupons = $branchContext->editableIn($branchContext->gymOrFail()->coupons())->whereKey($validated['ids']);
        $count = $validated['action'] === 'activate'
            ? $coupons->whereNotNull('deactivated_at')->update(['deactivated_at' => null])
            : $coupons->whereNull('deactivated_at')->update(['deactivated_at' => now()]);

        return back()->with('status', $count.' '.Str::plural('coupon', $count).' '.$validated['action'].'d.');
    }

    /**
     * @return Collection<int, string>
     */
    private function plans(BranchContext $branchContext): Collection
    {
        return $branchContext->availableIn($branchContext->gymOrFail()->membershipPlans())->active()->orderBy('app_sequence')->orderBy('name')->pluck('name', 'id');
    }

    private function find(Coupon $coupon, BranchContext $branchContext): Coupon
    {
        $branchContext->ensureEditable($coupon);

        return $coupon;
    }
}
