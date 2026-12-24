<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StaffAttendanceController extends Controller
{
    /**
     * Delete the ticked attendance records of a staff member at branches the user can manage.
     */
    public function destroy(Request $request, User $staff, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();

        abort_unless($staff->gym_id === $gym->id && $staff->hasRole(UserRole::Staff), 404);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one attendance record first.',
        ]);

        $count = $staff->staffAttendances()->whereKey($validated['ids'])
            ->whereIn('branch_id', $branchContext->branches()->pluck('id')->all())->delete();

        return back()->with('status', $count.' attendance '.Str::plural('record', $count).' deleted.');
    }
}
