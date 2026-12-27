<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\StaffAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClientTransferController extends Controller
{
    /**
     * Transfer Client: hand every client of one client rep, in the branches being viewed, to another staff member.
     * Only the gym owner and managers may change client reps.
     */
    public function __invoke(Request $request, BranchContext $branchContext, StaffAccess $access): RedirectResponse
    {
        $user = $request->user();
        abort_if($access->isStaff() && ! in_array($user->staffProfile?->employee_type, ['manager', 'gym_owner'], true), 403);

        $employeeIds = $branchContext->employees()->pluck('id')->all();
        $data = $request->validate([
            'transfer_from' => ['required', 'integer', Rule::in($employeeIds)],
            'transfer_to' => ['required', 'integer', Rule::in($employeeIds), 'different:transfer_from'],
        ], ['transfer_to.different' => 'Choose a different staff member to transfer the clients to.'], ['transfer_from' => 'client rep to transfer from', 'transfer_to' => 'client rep to transfer to']);

        $ids = Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'))->where('client_rep_id', $data['transfer_from'])->pluck('id');
        $count = Enquiry::query()->whereKey($ids)->update(['client_rep_id' => $data['transfer_to']]);

        return back()->with('status', $count.' '.Str::plural('client', $count).' transferred.');
    }
}
