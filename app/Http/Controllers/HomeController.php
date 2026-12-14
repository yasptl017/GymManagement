<?php

namespace App\Http\Controllers;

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

        return view('home', ['user' => $request->user()]);
    }
}
