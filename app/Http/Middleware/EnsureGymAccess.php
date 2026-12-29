<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\StaffAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EnsureGymAccess
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $gym = app(BranchContext::class)->gym();
        if ($gym?->isSuspended() || $gym?->parentGym?->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'This gym account is suspended. Please contact support.']);
        }
        if ($user?->hasRole(UserRole::GymOwner)) {
            return $next($request);
        }
        $access = app(StaffAccess::class);
        abort_unless($user?->hasRole(UserRole::Staff) && $access->allows($request->route()->getName(), $request->route()->parameters(), $request->input('action')), 403);
        $context = app(BranchContext::class);
        if ($request->filled('branch_id') && $request->route()->getName() !== 'gym.current-branch.update') {
            abort_unless(in_array($request->integer('branch_id'), $access->branchIds(), true), 404);
        }
        foreach ($request->route()->parameters() as $parameter) {
            if ($parameter instanceof User) {
                abort_unless($parameter->gym_id === $context->gymOrFail()->id, 404);
                if ($parameter->hasRole(UserRole::Trainer)) {
                    abort_unless($context->branches()->contains('id', $parameter->trainerProfile?->branch_id), 404);
                } elseif ($parameter->hasRole(UserRole::Staff)) {
                    abort_unless($parameter->staffProfile?->branches()->whereIn('branches.id', $access->branchIds())->exists(), 404);
                }
            }
        }
        if ($request->filled('client_rep_id') && $user->staffProfile->employee_type !== 'manager' && $user->staffProfile->employee_type !== 'gym_owner') {
            $existing = $request->route('enquiry')?->client_rep_id ?? $user->id;
            if ($request->integer('client_rep_id') !== $existing) {
                throw ValidationException::withMessages(['client_rep_id' => 'Only the owner or manager can change the client representative.']);
            }
        }
        // Defining a coupon's discount is not giving one; the coupon permission covers that.
        $grantsDiscount = ! str_starts_with((string) $request->route()->getName(), 'gym.coupons.');
        if ($grantsDiscount && ! $user->staffProfile->allow_discounting && ($request->float('discount') > 0 || $request->float('discount_amount') > 0)) {
            abort(403, 'Discounting is not allowed for this staff account.');
        }

        return $next($request);
    }
}
