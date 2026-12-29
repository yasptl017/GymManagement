<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\BranchContext;
use App\Support\BranchLogins;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchLoginController extends Controller
{
    /**
     * Give an existing branch its own login.
     */
    public function store(Request $request, Branch $center, BranchContext $context): RedirectResponse
    {
        $this->authorizeOwner($request, $center, $context);
        abort_if($center->login_user_id !== null, 422, 'This branch already has its own login.');

        $request->merge(['login_email' => is_string($request->input('login_email')) ? strtolower(trim($request->input('login_email'))) : $request->input('login_email')]);
        $data = $request->validate([
            'login_name' => ['required', 'string', 'max:255'],
            'login_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'login_password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'login_on_switch' => ['nullable', 'boolean'],
        ], [], ['login_name' => 'login name', 'login_email' => 'login email', 'login_password' => 'login password']);

        DB::transaction(fn () => BranchLogins::create($center, ['name' => $data['login_name'], 'email' => $data['login_email'], 'password' => $data['login_password']], $request->boolean('login_on_switch')));

        return redirect()->route('gym.fitness-center.centers.show', $center)->with('status', "Login {$data['login_email']} created for {$center->name}.");
    }

    /**
     * Turn the login prompt on switching on or off, or set a new password for the branch login.
     */
    public function update(Request $request, Branch $center, BranchContext $context): RedirectResponse
    {
        $this->authorizeOwner($request, $center, $context);
        $login = $center->loginUser ?? abort(404);

        $data = $request->validate([
            'login_on_switch' => ['nullable', 'boolean'],
            'login_password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [], ['login_password' => 'login password']);

        $center->forceFill(['login_on_switch' => $request->boolean('login_on_switch')])->save();

        if (filled($data['login_password'] ?? null)) {
            $login->forceFill(['password' => $data['login_password']])->save();
        }

        return redirect()->route('gym.fitness-center.centers.show', $center)->with('status', "Branch login for {$center->name} saved.");
    }

    /**
     * Only the gym owner manages branch logins; a branch login cannot change its own.
     */
    private function authorizeOwner(Request $request, Branch $center, BranchContext $context): void
    {
        abort_unless($request->user()->hasRole(UserRole::GymOwner), 403);
        abort_unless($center->gym_id === $context->gymOrFail()->id, 404);
    }
}
