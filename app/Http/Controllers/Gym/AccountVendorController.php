<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\AccountFilterRequest;
use App\Http\Requests\Gym\SaveAccountVendorRequest;
use App\Models\AccountVendor;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountVendorController extends Controller
{
    public function index(AccountFilterRequest $request, BranchContext $context): View
    {
        $items = AccountVendor::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->with('branch')
            ->when($request->validated('search'), fn ($q, $s) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$s.'%')->orWhere('contact_name', 'like', '%'.$s.'%')))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('gym.accounts.vendors', ['items' => $items, 'branches' => $context->branches(), 'selectedBranch' => $context->selected()]);
    }

    public function store(SaveAccountVendorRequest $request): RedirectResponse
    {
        $item = new AccountVendor($request->safe()->except('branch_id'));
        $item->branch_id = $request->integer('branch_id');
        $item->is_active = true;
        $item->save();

        return back()->with('status', 'Vendor added.');
    }

    public function update(SaveAccountVendorRequest $request, AccountVendor $vendor, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $vendor->branch_id), 404);
        $vendor->fill($request->safe()->except('branch_id'));
        abort_unless($vendor->branch_id === $request->integer('branch_id'), 422, 'A vendor cannot be moved to another branch.');
        $vendor->save();

        return back()->with('status', 'Vendor saved.');
    }

    public function bulk(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:100'], 'ids.*' => ['integer', 'distinct'], 'action' => ['required', Rule::in(['activate', 'deactivate', 'delete'])]]);
        DB::transaction(function () use ($data, $context): void {
            $items = AccountVendor::query()->whereIn('branch_id', $context->inScope()->pluck('id'))->whereKey($data['ids'])->lockForUpdate()->get();
            abort_unless($items->count() === count($data['ids']), 404);
            foreach ($items as $item) {
                if ($data['action'] === 'delete') {
                    $item->delete();
                } else {
                    $item->update(['is_active' => $data['action'] === 'activate']);
                }
            }
        });

        return back()->with('status', 'Selected vendors updated.');
    }
}
