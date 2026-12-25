<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessagingAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The super admin's Facebook app, which every gym's Ads Connect logs in with.
 */
class FacebookAppController extends Controller
{
    public function edit(): View
    {
        return view('admin.facebook-app', ['app' => MessagingAccount::for(null, 'facebook-app'), 'redirectUri' => route('gym.ads-connect.callback')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'app_id' => ['required', 'string', 'max:30', 'regex:/^\d+$/'],
            'app_secret' => ['nullable', 'string', 'max:100', 'regex:/^[A-Fa-f0-9]+$/'],
        ], ['app_id.regex' => 'The App ID has only digits.', 'app_secret.regex' => 'The App Secret has only hexadecimal characters (0-9, a-f).']);
        $app = MessagingAccount::for(null, 'facebook-app');
        if (filled($data['app_secret'] ?? null)) {
            $app->credentials = ['app_secret' => $data['app_secret']];
        }
        if (! $app->credential('app_secret')) {
            return back()->withErrors(['app_secret' => 'Enter the App Secret of the Facebook app.'])->withInput();
        }
        $app->settings = ['app_id' => $data['app_id']];
        $app->save();

        return redirect()->route('admin.facebook-app.edit')->with('status', 'Facebook app saved.');
    }
}
