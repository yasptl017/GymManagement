<?php

namespace App\Http\Controllers\Gym;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrainerAttendanceController extends Controller
{
    /**
     * Delete the ticked attendance records of a trainer.
     */
    public function destroy(Request $request, User $trainer, BranchContext $branchContext): RedirectResponse
    {
        $gym = $branchContext->gymOrFail();

        abort_unless($trainer->gym_id === $gym->id && $trainer->hasRole(UserRole::Trainer), 404);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Select at least one attendance record first.',
        ]);

        $count = $trainer->attendances()->whereKey($validated['ids'])->delete();

        return back()->with('status', $count.' attendance '.Str::plural('record', $count).' deleted.');
    }
}
