<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\StoreEnquiryRequest;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    /**
     * List enquiries for the selected branch, or for all branches.
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'convertibility' => ['nullable', Rule::in(EnquiryOptions::keys('convertibility'))],
            'status' => ['nullable', Rule::in(EnquiryOptions::keys('status'))],
        ]);

        $search = trim($filters['search'] ?? '');

        $enquiries = Enquiry::query()
            ->whereIn('branch_id', $branchContext->inScope()->pluck('id'))
            ->with(['branch', 'latestFollowUp'])
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                $query->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            }))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['convertibility'] ?? null, fn (Builder $query, string $convertibility) => $query->whereHas(
                'latestFollowUp',
                fn (Builder $query) => $query->where('convertibility', $convertibility),
            ))
            ->latest('enquiry_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('gym.enquiries.index', [
            'enquiries' => $enquiries,
            'search' => $search,
            'convertibility' => $filters['convertibility'] ?? '',
            'status' => $filters['status'] ?? '',
            'selectedBranch' => $branchContext->selected(),
        ]);
    }

    /**
     * Show the add-enquiry form.
     */
    public function create(Request $request, BranchContext $branchContext): View
    {
        $branchContext->gymOrFail();

        return view('gym.enquiries.create', [
            'branches' => $branchContext->branches(),
            'selectedBranch' => $branchContext->selected(),
            'currentUserName' => $request->user()->name,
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
            $enquiry->save();

            $followUp = $enquiry->followUps()->make($request->followUpAttributes());
            $followUp->created_by = $request->user()->id;
            $followUp->save();

            return $enquiry;
        });

        if ($request->boolean('add_another')) {
            return redirect()->route('gym.enquiries.create')
                ->with('status', "Enquiry for {$enquiry->customer_name} saved. Add the next one.");
        }

        return redirect()->route('gym.enquiries.index')
            ->with('status', "Enquiry for {$enquiry->customer_name} saved.");
    }
}
