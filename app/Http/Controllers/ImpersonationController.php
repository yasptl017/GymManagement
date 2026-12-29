<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Gym;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    /** Session key holding the super admin who opened a gym as its owner. */
    public const string SESSION_KEY = 'impersonator_id';

    /**
     * Open the gym's admin panel signed in as its owner, remembering the super admin to return to.
     */
    public function store(Request $request, Gym $gym): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin->hasRole(UserRole::SuperAdmin), 403);
        abort_if($gym->isSuspended(), 422, 'Activate the gym before opening it.');
        $owner = $gym->owner ?? abort(404);

        Auth::guard('web')->login($owner);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $admin->id);

        return redirect()->route('gym.dashboard')->with('status', "You are viewing {$gym->name} as {$owner->name}.");
    }

    /**
     * Go back to the super admin account that opened the gym.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $admin = User::query()->find($request->session()->pull(self::SESSION_KEY));
        abort_unless($admin?->hasRole(UserRole::SuperAdmin), 403);
        $gymId = $request->user()?->gym?->id ?? $request->user()?->gym_id;

        Auth::guard('web')->login($admin);
        $request->session()->regenerate();
        $request->session()->forget(BranchContext::SESSION_KEY);

        return $gymId !== null
            ? redirect()->route('admin.gyms.show', $gymId)->with('status', 'Back in the super admin panel.')
            : redirect()->route('admin.dashboard')->with('status', 'Back in the super admin panel.');
    }
}
