<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\EnquiryOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EnquiryStageController extends Controller
{
    /**
     * Apply a quick action from the list's row menu: close, mark not interested, or move to a stage.
     */
    public function __invoke(Request $request, Enquiry $enquiry): RedirectResponse
    {
        Gate::authorize('manage', $enquiry);

        $action = $request->validate([
            'action' => ['required', Rule::in(['close', 'not_interested', ...EnquiryOptions::ROW_ACTION_STAGES])],
        ])['action'];

        $message = match ($action) {
            'close' => $this->changeStatus($enquiry, 'converted', 'closed'),
            'not_interested' => $this->changeStatus($enquiry, 'lost', 'marked not interested'),
            default => $this->changeStage($enquiry, $action),
        };

        return back()->with('status', $message);
    }

    private function changeStatus(Enquiry $enquiry, string $status, string $verb): string
    {
        $enquiry->status = $status;
        $enquiry->save();

        return "Enquiry for {$enquiry->customer_name} {$verb}.";
    }

    private function changeStage(Enquiry $enquiry, string $stage): string
    {
        $enquiry->followup_stage = $stage;

        if ($stage === 'payment_received') {
            $enquiry->status = 'converted';
        }

        $enquiry->save();

        return "{$enquiry->customer_name} moved to ".EnquiryOptions::label('followup_stage', $stage).'.';
    }
}
