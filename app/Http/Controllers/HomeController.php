<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Send the signed-in user to the home page for their role.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        if ($request->user()->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($request->user()->hasRole(UserRole::GymOwner) && $request->user()->gym()->exists()) {
            return redirect()->route('gym.dashboard');
        }

        if ($request->user()->hasRole(UserRole::Staff) && $request->user()->staffProfile?->isActive()) {
            return redirect()->route('gym.dashboard');
        }

        return view('home', ['user' => $request->user()]);
    }
}
