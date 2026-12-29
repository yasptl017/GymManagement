<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Gym;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Every login on the platform: owners, staff, trainers and super admins, with the gym each belongs to.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_map(fn (UserRole $role): string => $role->value, UserRole::cases()))],
            'gym_id' => ['nullable', 'integer', Rule::exists('gyms', 'id')],
        ]);
        $search = trim($filters['search'] ?? '');

        $users = User::query()
            ->with(['gym:id,owner_id,name', 'employer:id,name'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
            ->when($filters['gym_id'] ?? null, fn (Builder $query, int $gymId) => $query->where(fn (Builder $query) => $query->where('gym_id', $gymId)
                ->orWhereKey(Gym::query()->whereKey($gymId)->value('owner_id'))))
            ->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'gyms' => Gym::query()->orderBy('name')->pluck('name', 'id'),
            'roles' => collect(UserRole::cases())->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->label()])->all(),
        ]);
    }

    /**
     * Set a new password for a gym login, e.g. when its owner forgot theirs.
     */
    public function password(Request $request, User $user): RedirectResponse
    {
        abort_if($user->hasRole(UserRole::SuperAdmin) && ! $user->is($request->user()), 403, 'Super admins change their own password.');
        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'max:255', 'confirmed']]);
        $user->forceFill(['password' => $data['password']])->save();

        return back()->with('status', "New password set for {$user->email}.");
    }
}
