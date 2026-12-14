<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListFollowUpsRequest;
use App\Models\EnquiryFollowUp;
use App\Support\BranchContext;
use App\Support\Csv;
use App\Support\EnquiryOptions;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FollowUpExportController extends Controller
{
    /**
     * Download the follow-ups shown on the dashboard as a CSV file.
     */
    public function __invoke(ListFollowUpsRequest $request, BranchContext $branchContext): StreamedResponse
    {
        $filter = $request->filter();
        $followUps = $filter->order($filter->apply(EnquiryFollowUp::query()->inBranches($branchContext->inScope()->pluck('id'))))
            ->with(['enquiry.branch', 'enquiry.clientRep', 'assignee', 'creator']);

        $filename = 'follow-ups-'.$filter->mode().'-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($followUps): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Enquiry Code', 'Client Name', 'Mobile', 'Client Type', 'Branch', 'Follow Up Type', 'Logged On', 'Next Follow Up',
                'Assigned To', 'Comment Added By', 'Client Rep', 'Call Response', 'Convertibility', 'Contact Type', 'Comment',
            ]);

            foreach ($followUps->lazy(200) as $followUp) {
                $enquiry = $followUp->enquiry;

                fputcsv($output, array_map(Csv::safeCell(...), [
                    $enquiry->code,
                    $enquiry->customer_name,
                    $enquiry->contact_number,
                    $enquiry->status === 'converted' ? 'Member' : 'Enquiry',
                    $enquiry->branch->name,
                    EnquiryOptions::label('followup_type', $followUp->type),
                    $followUp->created_at->format('Y-m-d H:i'),
                    $followUp->next_followup_date->toDateString(),
                    $followUp->assignee?->name ?? 'System Generated',
                    $followUp->creator?->name ?? 'System Generated',
                    $enquiry->clientRep?->name,
                    EnquiryOptions::label('response', $followUp->response),
                    EnquiryOptions::label('convertibility', $followUp->convertibility),
                    EnquiryOptions::label('contact_type', $followUp->contact_type),
                    $followUp->comment,
                ]));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
