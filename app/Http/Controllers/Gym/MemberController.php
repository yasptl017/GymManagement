<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListClientsRequest;
use App\Http\Requests\Gym\StoreMemberRequest;
use App\Http\Requests\Gym\StoreQuickMemberRequest;
use App\Models\Enquiry;
use App\Models\MemberImportError;
use App\Support\BranchContext;
use App\Support\ClientFilter;
use App\Support\Csv;
use App\Support\EnquiryOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberController extends Controller
{
    /**
     * The My Members list: members of the selected branch, or of all branches.
     */
    public function index(ListClientsRequest $request, BranchContext $branchContext): View
    {
        $filter = $request->filter();

        $members = $this->members($filter, $branchContext)
            ->with(['creator', 'latestSubscription'])
            ->withExists('subscriptions')
            ->withExists(['attendances as is_training' => fn (Builder $query) => $query
                ->whereDate('checked_in_at', today())
                ->whereNull('checked_out_at')])
            ->latest('enquiry_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('gym.members.index', [
            'members' => $members,
            'filter' => $filter,
            'totalMembers' => $this->scopedMembers($branchContext)->count(),
            'statusCounts' => collect(ClientFilter::MEMBER_STATUSES)
                ->map(fn (string $label, string $status): int => ClientFilter::whereMemberStatus($this->scopedMembers($branchContext), $status)->count())
                ->all(),
            'importErrorCount' => MemberImportError::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'))->count(),
            'employees' => $branchContext->employees(),
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Download the filtered My Members list as a CSV file.
     */
    public function export(ListClientsRequest $request, BranchContext $branchContext): StreamedResponse
    {
        $members = $this->members($request->filter(), $branchContext)
            ->with(['branch', 'creator', 'clientRep', 'assignedTrainer', 'latestSubscription'])
            ->latest('enquiry_date')
            ->latest('id');

        return response()->streamDownload(function () use ($members): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Member Code', 'Member Name', 'Mobile', 'Email', 'Gender', 'Branch', 'Added By', 'Client Rep',
                'Assigned Trainer', 'Source of Promotion', 'Subscription', 'Subscription Ends', 'Members Status',
            ]);

            foreach ($members->lazy(200) as $member) {
                fputcsv($output, array_map(Csv::safeCell(...), [
                    $member->code,
                    $member->customer_name,
                    $member->contact_number,
                    $member->customer_email,
                    EnquiryOptions::label('gender', $member->gender),
                    $member->branch->name,
                    $member->creator?->name,
                    $member->clientRep?->name,
                    $member->assignedTrainer?->name,
                    EnquiryOptions::label('source_promotion', $member->source_promotion),
                    $member->latestSubscription?->plan_name,
                    $member->latestSubscription?->end_date->toDateString(),
                    ClientFilter::subscriptionStatusLabel($member->latestSubscription),
                ]));
            }

            fclose($output);
        }, 'members-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Members in scope, filtered.
     *
     * @return Builder<Enquiry>
     */
    private function members(ClientFilter $filter, BranchContext $branchContext): Builder
    {
        $branchContext->gymOrFail();

        return $filter->apply(Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'))->members());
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

    /**
     * Active members of the branches in scope.
     *
     * @return Builder<Enquiry>
     */
    private function scopedMembers(BranchContext $branchContext): Builder
    {
        return Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'))->active()->members();
    }
}
