<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListClientsRequest;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\ClientFilter;
use App\Support\Csv;
use App\Support\EnquiryOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The Client DataBase: every client, enquiry or member, in one list.
 */
class ClientDatabaseController extends Controller
{
    /**
     * List clients of the selected branch, or of all branches.
     */
    public function index(ListClientsRequest $request, BranchContext $branchContext): View
    {
        $filter = $request->filter();

        $clients = $this->clients($filter, $branchContext)
            ->with(['clientRep', 'latestFollowUp'])
            ->withExists('subscriptions')
            ->latest('enquiry_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $inScope = fn (): Builder => Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id'))->active();

        return view('gym.members.clients', [
            'clients' => $clients,
            'filter' => $filter,
            'totalEnquiries' => $inScope()->prospects()->count(),
            'totalMembers' => $inScope()->members()->count(),
            'employees' => $branchContext->employees(),
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Download the filtered client list as a CSV file.
     */
    public function export(ListClientsRequest $request, BranchContext $branchContext): StreamedResponse
    {
        $clients = $this->clients($request->filter(), $branchContext)
            ->with(['branch', 'clientRep', 'assignedTrainer'])
            ->withExists('subscriptions')
            ->latest('enquiry_date')
            ->latest('id');

        return response()->streamDownload(function () use ($clients): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Client Code', 'Date of Entry', 'Client Name', 'Mobile', 'Email', 'Gender', 'Type', 'Branch',
                'Handled By', 'Assigned Trainer', 'Source of Promotion', 'Employment Type',
            ]);

            foreach ($clients->lazy(200) as $client) {
                fputcsv($output, array_map(Csv::safeCell(...), [
                    $client->code,
                    $client->enquiry_date->toDateString(),
                    $client->customer_name,
                    $client->contact_number,
                    $client->customer_email,
                    EnquiryOptions::label('gender', $client->gender),
                    $client->is_member ? 'Member' : 'Enquiry',
                    $client->branch->name,
                    $client->clientRep?->name,
                    $client->assignedTrainer?->name,
                    EnquiryOptions::label('source_promotion', $client->source_promotion),
                    EnquiryOptions::label('employment_status', $client->employment_status),
                ]));
            }

            fclose($output);
        }, 'clients-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Clients in scope, filtered.
     *
     * @return Builder<Enquiry>
     */
    private function clients(ClientFilter $filter, BranchContext $branchContext): Builder
    {
        $branchContext->gymOrFail();

        return $filter->apply(Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id')));
    }
}
