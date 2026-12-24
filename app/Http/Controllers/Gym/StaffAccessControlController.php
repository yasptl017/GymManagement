<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveStaffAccessControlRequest;
use App\Models\StaffAccessControl;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StaffAccessControlController extends Controller
{
    /**
     * The permissions and report menus each staff role has, for the whole gym.
     */
    public function edit(BranchContext $branchContext): View
    {
        $control = StaffAccessControl::query()->where('gym_id', $branchContext->gymOrFail()->id)->first();

        return view('gym.staff.access', [
            'permissions' => $control?->permissions ?? [],
            'menuAccess' => $control?->menu_access ?? [],
        ]);
    }

    public function update(SaveStaffAccessControlRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $control = StaffAccessControl::query()->firstOrNew(['gym_id' => $branchContext->gymOrFail()->id]);
        $control->forceFill([
            'permissions' => array_map('array_values', $request->validated('permissions') ?? []),
            'menu_access' => array_map('array_values', $request->validated('menu_access') ?? []),
        ])->save();

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.staff.index')->with('status', 'Staff access control saved.');
        }

        return redirect()->route('gym.staff.access.edit')->with('status', 'Staff access control saved.');
    }
}
