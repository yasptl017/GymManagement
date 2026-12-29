<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\User;

/**
 * Separate sign-ins for single branches: an owner level staff account that works at its branch only.
 */
class BranchLogins
{
    /**
     * Give the branch its own login. With $loginOnSwitch, anyone switching to or from the branch is signed
     * out and asked for the other login.
     *
     * @param  array{name: string, email: string, password: string}  $login
     */
    public static function create(Branch $branch, array $login, bool $loginOnSwitch): User
    {
        $user = new User(['name' => $login['name'], 'email' => $login['email'], 'password' => $login['password']]);
        $user->forceFill(['role' => UserRole::Staff, 'gym_id' => $branch->gym_id])->save();

        [$firstName, $lastName] = array_pad(explode(' ', $login['name'], 2), 2, '');
        $profile = $user->staffProfile()->make([
            'first_name' => mb_substr($firstName, 0, 100),
            'last_name' => mb_substr($lastName !== '' ? $lastName : $branch->name, 0, 100),
            'mobile' => mb_substr((string) preg_replace('/\D+/', '', (string) $branch->phone), -20),
            'gender' => 'other',
            'employee_type' => 'gym_owner',
        ]);
        $profile->allow_discounting = true;
        $profile->save();
        $profile->branches()->sync([$branch->id]);

        $branch->forceFill(['login_user_id' => $user->id, 'login_on_switch' => $loginOnSwitch])->save();

        return $user;
    }
}
