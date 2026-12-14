<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\DemoBranchData;
use App\Support\EnquiryFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Searchable code lists shown in the "Lookup member code" and "Lookup enquiry code" popups.
 */
class LookupController extends Controller
{
    /**
     * How many matches a lookup shows at once.
     */
    private const int LIMIT = 20;

    /**
     * Enquiries matching a name, mobile number, email or enquiry code.
     */
    public function enquiries(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $search = $this->search($request);
        $enquiries = (new EnquiryFilter(['search' => $search]))
            ->apply(Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id')));

        return view('gym.lookups.enquiries', [
            'enquiries' => (clone $enquiries)->with('branch')->latest('enquiry_date')->latest('id')->limit(self::LIMIT)->get(),
            'total' => $enquiries->count(),
            'search' => $search,
            'limit' => self::LIMIT,
        ]);
    }

    /**
     * Members matching a name or member code.
     */
    public function members(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $search = $this->search($request);
        $members = DemoBranchData::membersFor($branchContext->inScope())
            ->when($search !== '', fn ($members) => $members->filter(
                fn (array $member): bool => str_contains(strtolower($member['name'].' '.$member['code']), strtolower($search))
            ))
            ->values();

        return view('gym.lookups.members', [
            'members' => $members->take(self::LIMIT),
            'total' => $members->count(),
            'search' => $search,
            'limit' => self::LIMIT,
        ]);
    }

    private function search(Request $request): string
    {
        return mb_substr(trim($request->string('search')->toString()), 0, 100);
    }
}
