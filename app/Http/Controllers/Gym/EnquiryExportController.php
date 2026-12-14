<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListEnquiriesRequest;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryExportController extends Controller
{
    /**
     * Download the filtered enquiry list as a CSV file.
     */
    public function __invoke(ListEnquiriesRequest $request, BranchContext $branchContext): StreamedResponse
    {
        $enquiries = $request->filter()
            ->apply(Enquiry::query()->whereIn('branch_id', $branchContext->inScope()->pluck('id')))
            ->with(['branch', 'clientRep', 'assignedTrainer', 'latestFollowUp.assignee'])
            ->latest('enquiry_date')
            ->latest('id');

        $filename = 'enquiries-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($enquiries): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Enquiry Code', 'Date of Enquiry', 'First Name', 'Last Name', 'Mobile', 'Alternate Mobile', 'Email', 'Gender',
                'Branch', 'Handled By', 'Assigned Trainer', 'Source of Enquiry', 'Source of Promotion', 'Followup Stage',
                'Trial Booked', 'Lead Type', 'Lead Status', 'Next Follow Up', 'Assigned To', 'Comment', 'Remarks',
            ]);

            foreach ($enquiries->lazy(200) as $enquiry) {
                $followUp = $enquiry->latestFollowUp;

                fputcsv($output, array_map($this->safeCell(...), [
                    $enquiry->code,
                    $enquiry->enquiry_date->toDateString(),
                    $enquiry->customer_first_name,
                    $enquiry->customer_last_name,
                    $enquiry->mobile ? "{$enquiry->country_code} {$enquiry->mobile}" : '',
                    $enquiry->alternate_mobile ? "{$enquiry->alternate_country_code} {$enquiry->alternate_mobile}" : '',
                    $enquiry->customer_email,
                    EnquiryOptions::label('gender', $enquiry->gender),
                    $enquiry->branch->name,
                    $enquiry->clientRep?->name,
                    $enquiry->assignedTrainer?->name,
                    EnquiryOptions::label('source_enquiry', $enquiry->source_enquiry),
                    EnquiryOptions::label('source_promotion', $enquiry->source_promotion),
                    EnquiryOptions::label('followup_stage', $enquiry->followup_stage),
                    $enquiry->has_trial_booked ? 'Yes' : 'No',
                    EnquiryOptions::label('convertibility', $followUp?->convertibility),
                    EnquiryOptions::label('status', $enquiry->status),
                    $followUp?->next_followup_date->toDateString(),
                    $followUp?->assignee?->name,
                    $followUp?->comment,
                    $enquiry->remarks,
                ]));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Stop spreadsheet apps from treating customer-entered text as a formula.
     */
    private function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
