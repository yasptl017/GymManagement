<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Enquiry;
use App\Models\Gym;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    /**
     * Every branch of every gym, with its members and how it signs in.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'gym_id' => ['nullable', 'integer', Rule::exists('gyms', 'id')],
            'status' => ['nullable', Rule::in(['open', 'closed'])],
        ]);
        $search = trim($filters['search'] ?? '');

        $branches = Branch::query()
            ->with(['gym:id,name,status,parent_gym_id', 'loginUser:id,email'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
            ->when($filters['gym_id'] ?? null, fn (Builder $query, int $gymId) => $query->where('gym_id', $gymId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'open'))
            ->orderBy('gym_id')->orderBy('name')
            ->paginate(30)->withQueryString();
        $ids = $branches->getCollection()->pluck('id');

        return view('admin.branches.index', [
            'branches' => $branches,
            'filters' => $filters,
            'gyms' => Gym::query()->orderBy('name')->pluck('name', 'id'),
            'members' => Enquiry::query()->whereIn('branch_id', $ids)->members()->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->toBase()->pluck('total', 'branch_id'),
            'liveMembers' => Enquiry::query()->whereIn('branch_id', $ids)->active()->whereHas('subscriptions', fn (Builder $query) => $query->active())
                ->selectRaw('branch_id, COUNT(*) AS total')->groupBy('branch_id')->toBase()->pluck('total', 'branch_id'),
        ]);
    }

    /**
     * Open or close the ticked branches.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['open', 'close'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one branch first.']);

        $count = Branch::query()->whereKey($data['ids'])->update(['is_active' => $data['action'] === 'open']);

        return back()->with('status', $count.' '.Str::plural('branch', $count).' '.($data['action'] === 'open' ? 'opened' : 'closed').'.');
    }
}
