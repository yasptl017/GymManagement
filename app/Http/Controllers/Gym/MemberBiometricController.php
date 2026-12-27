<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BiometricSync;
use App\Support\BranchContext;
use App\Support\MemberProfileOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Perform Biometric Device Operations For Customer: add, re-add, block or unblock the member on the
 * devices of their branch. Devices pick the command up on their next poll.
 */
class MemberBiometricController extends Controller
{
    public function update(Request $request, Enquiry $member, BranchContext $context): RedirectResponse
    {
        $context->ensureClient($member);
        $action = $request->validate(['action' => ['required', Rule::in(array_keys(MemberProfileOptions::BIOMETRIC_ACTIONS))]])['action'];

        $devices = BiometricSync::queue($member, $action, $request->user());
        if ($devices === 0) {
            return back()->withErrors(['biometric' => 'No biometric device is registered for '.$member->branch->name.'. Add one in Fitness Center Biometric Manager.']);
        }

        $label = MemberProfileOptions::BIOMETRIC_ACTIONS[$action]['label'];

        return back()->with('status', "{$label} sent to {$devices} ".str('device')->plural($devices).'. It is applied the next time the device connects.');
    }
}
