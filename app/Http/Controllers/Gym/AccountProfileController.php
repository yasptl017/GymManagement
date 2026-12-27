<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * My Profile: the signed-in user's name, email and password.
 */
class AccountProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('gym.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);
        $user->fill($data)->save();

        return redirect()->route('gym.profile.edit')->with('status', 'Profile saved.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed', 'different:current_password'],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $request->string('password')->toString()])->save();
        $request->session()->regenerate();

        return redirect()->route('gym.profile.edit')->with('status', 'Password changed.');
    }
}
