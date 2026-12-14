<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\TransferFollowUpsRequest;
use App\Models\EnquiryFollowUp;
use App\Support\BranchContext;
use App\Support\FollowUpFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class FollowUpTransferController extends Controller
{
    /**
     * Hand every open follow-up of one staff member, in the selected branch scope, to another.
     */
    public function __invoke(TransferFollowUpsRequest $request, BranchContext $branchContext): RedirectResponse
    {
        $from = $request->validated('transfer_from');

        // Collect ids first: MySQL cannot update a table that its own subquery reads.
        $ids = EnquiryFollowUp::query()
            ->inBranches($branchContext->inScope()->pluck('id'))
            ->pending()
            ->when($from === FollowUpFilter::SYSTEM, fn ($query) => $query->whereNull('assigned_to_id'), fn ($query) => $query->where('assigned_to_id', $from))
            ->pluck('id');

        $count = EnquiryFollowUp::query()->whereKey($ids)->update(['assigned_to_id' => $request->validated('transfer_to')]);

        return back()->with('status', $count.' open '.Str::plural('follow up', $count).' transferred.');
    }
}
