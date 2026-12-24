<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\ListEnquiriesRequest;
use App\Http\Requests\Gym\StoreEnquiryRequest;
use App\Http\Requests\Gym\UpdateEnquiryRequest;
use App\Models\Batch;
use App\Models\Enquiry;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    /**
     * List enquiries for the selected branch, or for all branches.
     */
    public function index(ListEnquiriesRequest $request, BranchContext $branchContext): View
    {
        $filter = $request->filter();
        $branchIds = $branchContext->inScope()->pluck('id');
        $inScope = fn (): Builder => Enquiry::query()->whereIn('branch_id', $branchIds);

        $enquiries = $filter->apply($inScope())
            ->with(['branch', 'clientRep', 'latestFollowUp.assignee'])
            ->latest('enquiry_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statusCounts = $inScope()->active()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $employees = $branchContext->employees();

        $staffSummary = $filter->applyExceptStatus($inScope())
            ->whereIn('status', ['open', 'lost'])
            ->selectRaw('client_rep_id, count(*) as total')
            ->groupBy('client_rep_id')
            ->pluck('total', 'client_rep_id')
            ->map(fn (int|string $total, int|string $clientRepId): array => [
                'name' => $employees->firstWhere('id', (int) $clientRepId)?->name ?? 'Not Assigned',
                'total' => (int) $total,
            ])
            ->sortByDesc('total')
            ->values();

        return view('gym.enquiries.index', [
            'enquiries' => $enquiries,
            'filter' => $filter,
            'statusCounts' => $statusCounts,
            'staffSummary' => $staffSummary,
            'employees' => $employees,
            'trainers' => $branchContext->trainers(),
            'selectedBranch' => $branchContext->selected(),
            'currentUserId' => $request->user()->id,
        ]);
    }

    /**
     * Show the add-enquiry form.
     */
    public function create(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $branches = $branchContext->branches();
        $selectedBranch = $branchContext->selected();
        $currentUserId = $request->user()->id;

        return $this->form($branchContext, null, [
            'branch_id' => $selectedBranch?->id ?? ($branches->count() === 1 ? $branches->first()->id : null),
            'country_code' => '+91',
            'alternate_country_code' => '+91',
            'mobile_withheld' => false,
            'enquiry_date' => today()->toDateString(),
            'client_rep_id' => $currentUserId,
            'source_promotion' => 'unknown',
            'source_enquiry' => 'unknown',
            'followup_stage' => 'tapped',
            'followup_type' => 'enquiry',
            'followup_assigned_to_id' => $currentUserId,
            'followup_response' => 'follow_up_again',
            'followup_contact_type' => 'phone',
            'employment_status' => 'unknown',
            'country' => 'India',
            'interested_in' => [],
        ]);
    }

    /**
     * Save a new enquiry together with its first follow-up.
     */
    public function store(StoreEnquiryRequest $request): RedirectResponse
    {
        $enquiry = DB::transaction(function () use ($request): Enquiry {
            $enquiry = new Enquiry($request->enquiryAttributes());
            $enquiry->branch_id = $request->integer('branch_id');
            $enquiry->created_by = $request->user()->id;
            $enquiry->status = $request->resultingStatus();
            $enquiry->save();

            $followUp = $enquiry->followUps()->make($request->followUpAttributes());
            $followUp->created_by = $request->user()->id;
            $followUp->save();

            return $enquiry;
        });

        if ($request->input('action') === 'save_and_close') {
            return redirect()->route('gym.enquiries.index')
                ->with('status', "Enquiry for {$enquiry->customer_name} saved.");
        }

        return redirect()->route('gym.enquiries.create')
            ->with('status', "Enquiry for {$enquiry->customer_name} saved. You can add the next one.");
    }

    /**
     * Show the edit form for an enquiry's details.
     */
    public function edit(Enquiry $enquiry, BranchContext $branchContext): View
    {
        Gate::authorize('manage', $enquiry);

        $values = $enquiry->only($enquiry->getFillable());
        $values['branch_id'] = $enquiry->branch_id;
        $values['date_of_birth'] = $enquiry->date_of_birth?->toDateString();
        $values['enquiry_date'] = $enquiry->enquiry_date->toDateString();
        $values['interested_in'] = $enquiry->interested_in ?? [];

        return $this->form($branchContext, $enquiry, $values);
    }

    /**
     * Save changes to an enquiry's details.
     */
    public function update(UpdateEnquiryRequest $request, Enquiry $enquiry): RedirectResponse
    {
        $enquiry->fill($request->enquiryAttributes());
        $enquiry->branch_id = $request->integer('branch_id');
        $enquiry->save();

        return redirect()->route('gym.enquiries.index')
            ->with('status', "Enquiry for {$enquiry->customer_name} updated.");
    }

    /**
     * Tell the form whether a mobile number is already on file for this gym.
     */
    public function checkMobile(Request $request, BranchContext $branchContext): JsonResponse
    {
        $branchContext->gymOrFail();

        $validated = $request->validate([
            'mobile' => ['required', 'digits:10'],
            'except' => ['nullable', 'integer'],
        ]);

        $existing = Enquiry::query()
            ->whereIn('branch_id', $branchContext->branches()->pluck('id'))
            ->when($validated['except'] ?? null, fn (Builder $query, int $id) => $query->whereKeyNot($id))
            ->where(fn (Builder $query) => $query
                ->where('mobile', $validated['mobile'])
                ->orWhere('alternate_mobile', $validated['mobile']))
            ->with('branch')
            ->latest('id')
            ->first();

        return response()->json([
            'exists' => $existing !== null,
            'name' => $existing?->customer_name,
            'branch' => $existing?->branch->name,
            'url' => $existing ? route('gym.enquiries.index', ['search' => $validated['mobile']]) : null,
        ]);
    }

    /**
     * Render the shared add/edit form.
     *
     * @param  array<string, mixed>  $values  The field values to start from.
     */
    private function form(BranchContext $branchContext, ?Enquiry $enquiry, array $values): View
    {
        return view('gym.enquiries.form', [
            'enquiry' => $enquiry,
            'values' => $values,
            'branches' => $branchContext->branches(),
            'selectedBranch' => $branchContext->selected(),
            'employees' => $branchContext->employees(),
            'trainers' => $branchContext->trainers(),
            'batches' => Batch::query()->whereIn('branch_id', $branchContext->branches()->pluck('id'))->active()->with('branch')->orderBy('start_time')->get(),
        ]);
    }
}
