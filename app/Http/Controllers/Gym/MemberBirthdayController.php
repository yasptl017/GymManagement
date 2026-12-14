<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListMemberBirthdaysRequest;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\EnquiryOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberBirthdayController extends Controller
{
    /**
     * List the members whose birthday falls in the chosen range (the last 30 days by default).
     */
    public function index(ListMemberBirthdaysRequest $request, BranchContext $branchContext): View
    {
        $members = $this->query($request, $branchContext)
            ->with(['branch', 'creator', 'clientRep'])
            ->paginate(25)
            ->withQueryString();

        return view('gym.members.birthdays', [
            'members' => $members,
            'filter' => $request->filter(),
            'employees' => $branchContext->employees(),
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
            'currentUserId' => $request->user()->id,
        ]);
    }

    /**
     * Download the filtered birthday list as a CSV file.
     */
    public function export(ListMemberBirthdaysRequest $request, BranchContext $branchContext): StreamedResponse
    {
        $members = $this->query($request, $branchContext)->with(['branch', 'creator', 'clientRep']);

        return response()->streamDownload(function () use ($members): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, ['Member Code', 'Member Name', 'Mobile', 'Email', 'Gender', 'Birthday Date', 'Branch', 'Added By', 'Client Rep', 'Status']);

            foreach ($members->lazy(200) as $member) {
                fputcsv($output, array_map(Csv::safeCell(...), [
                    $member->code,
                    $member->customer_name,
                    $member->contact_number,
                    $member->customer_email,
                    EnquiryOptions::label('gender', $member->gender),
                    $member->date_of_birth->toDateString(),
                    $member->branch->name,
                    $member->creator?->name,
                    $member->clientRep?->name,
                    $member->deactivated_at === null ? 'Active' : 'Inactive',
                ]));
            }

            fclose($output);
        }, 'member-birthdays-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<Enquiry>
     */
    private function query(ListMemberBirthdaysRequest $request, BranchContext $branchContext): Builder
    {
        return $request->filter()->apply(
            Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id')),
        );
    }
}
