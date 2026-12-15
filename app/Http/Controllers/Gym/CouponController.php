<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreCouponRequest;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    /**
     * List the gym's coupons, newest first.
     */
    public function index(BranchContext $branchContext): View
    {
        $coupons = $branchContext->gymOrFail()
            ->coupons()
            ->with('membershipPlan:id,name')
            ->latest()
            ->latest('id')
            ->paginate(25);

        return view('gym.coupons.index', ['coupons' => $coupons]);
    }

    /**
     * Show the Add Coupon form.
     */
    public function create(BranchContext $branchContext): View
    {
        return view('gym.coupons.create', [
            'membershipPlans' => $branchContext->gymOrFail()->membershipPlans()->orderBy('app_sequence')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Save a new coupon for the gym.
     */
    public function store(StoreCouponRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $coupon = $branchContext->gymOrFail()->coupons()->make($request->couponAttributes());
        $coupon->created_by = $request->user()->id;
        $coupon->save();

        $message = "Coupon {$coupon->code} saved.";

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.coupons.index')->with('status', $message);
        }

        return redirect()->route('gym.coupons.create')->with('status', $message.' You can add the next coupon.');
    }
}
