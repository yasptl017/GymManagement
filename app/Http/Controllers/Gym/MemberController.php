<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreMemberRequest;
use App\Http\Requests\Gym\StoreQuickMemberRequest;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\DemoBranchData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MemberController extends Controller
{
    /**
     * List members of the selected branch, or of all branches.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();

        $members = DemoBranchData::membersFor($branchContext->inScope())
            ->when($search !== '', fn ($members) => $members->filter(
                fn (array $member): bool => str_contains(strtolower($member['name'].' '.$member['code']), strtolower($search))
            ))
            ->when($status !== '', fn ($members) => $members->where('status', $status))
            ->values();

        return view('gym.members.index', [
            'members' => $members,
            'search' => $search,
            'status' => $status,
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Show the Add Member form.
     */
    public function create(Request $request, BranchContext $branchContext): View
    {
        return view('gym.members.create', $this->formData($request, $branchContext));
    }

    /**
     * Show the Quick Member form: the essentials only, dated today.
     */
    public function quickCreate(Request $request, BranchContext $branchContext): View
    {
        return view('gym.members.quick-create', $this->formData($request, $branchContext));
    }

    /**
     * Save a member from the Add Member form.
     */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        return $this->save($request, 'gym.members.create');
    }

    /**
     * Save a member from the Quick Member form.
     */
    public function quickStore(StoreQuickMemberRequest $request): RedirectResponse
    {
        return $this->save($request, 'gym.members.quick-create');
    }

    /**
     * Save a new member. Without a membership they are kept as a new enquiry, with a first
     * follow-up for their client rep so they show up on the follow-up dashboard.
     *
     * @param  string  $formRoute  Where "Save" returns to for the next member.
     */
    private function save(StoreMemberRequest $request, string $formRoute): RedirectResponse
    {
        $member = DB::transaction(function () use ($request): Enquiry {
            $member = new Enquiry($request->memberAttributes());
            $member->branch_id = $request->integer('branch_id');
            $member->created_by = $request->user()->id;
            $member->status = 'open';
            $member->save();

            $followUp = $member->followUps()->make([
                'type' => 'enquiry',
                'assigned_to_id' => $member->client_rep_id,
                'response' => 'follow_up_again',
                'convertibility' => 'unpitched',
                'contact_type' => 'in_person',
                'next_followup_date' => today(),
                'comment' => 'Added from Add Member. Assign a membership to make them a member.',
            ]);
            $followUp->created_by = $request->user()->id;
            $followUp->save();

            return $member;
        });

        $message = "{$member->customer_name} added as a new enquiry until a membership is assigned.";

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.enquiries.index', ['search' => $member->mobile ?? $member->customer_name])->with('status', $message);
        }

        return redirect()->route($formRoute)->with('status', $message.' You can add the next member.');
    }

    /**
     * Branches, staff and starting values for the member forms.
     *
     * @return array<string, mixed>
     */
    private function formData(Request $request, BranchContext $branchContext): array
    {
        $branchContext->gymOrFail();

        $branches = $branchContext->branches();

        return [
            'values' => [
                'branch_id' => $branchContext->selected()?->id ?? ($branches->count() === 1 ? $branches->first()->id : null),
                'country_code' => '+91',
                'alternate_country_code' => '+91',
                'mobile_withheld' => false,
                'enquiry_date' => today()->toDateString(),
                'client_rep_id' => $request->user()->id,
                'member_status' => 'new_enquiry',
                'source_promotion' => 'unknown',
                'employment_status' => 'unknown',
                'country' => 'India',
                'interested_in' => [],
            ],
            'branches' => $branches,
            'selectedBranch' => $branchContext->selected(),
            'employees' => $branchContext->employees(),
            'trainers' => $branchContext->trainers(),
        ];
    }
}
