<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow the request only when the user has one of the given roles.
     *
     * Usage: ->middleware('role:super_admin,gym_owner')
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $isAllowed = $user !== null && collect($roles)
            ->map(fn (string $role): UserRole => UserRole::from($role))
            ->contains(fn (UserRole $role): bool => $user->hasRole($role));

        abort_unless($isAllowed, Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
