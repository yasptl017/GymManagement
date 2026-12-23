<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveEquipmentRequest;
use App\Models\Equipment;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'edit' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['working', 'faulty', 'inactive'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
        $query = Equipment::query()->whereIn('branch_id', $context->inScope()->pluck('id'));
        $editing = $request->filled('edit') ? (clone $query)->findOrFail($request->integer('edit')) : null;
        $items = $query->with('branch')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('serial_number', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('purchased_on', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('purchased_on', '<=', $to))
            ->latest()->paginate(20)->withQueryString();

        return view('gym.fitness-center.equipment', ['items' => $items, 'editing' => $editing, 'branches' => $context->branches(), 'selectedBranch' => $context->selected()]);
    }

    public function store(SaveEquipmentRequest $request, BranchContext $context): RedirectResponse
    {
        $item = new Equipment($request->safe()->except('branch_id'));
        $item->branch()->associate($context->gymOrFail()->branches()->findOrFail($request->integer('branch_id')));
        $item->save();

        return redirect()->route('gym.fitness-center.equipment.index')->with('status', 'Equipment added.');
    }

    public function update(SaveEquipmentRequest $request, Equipment $equipment, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $equipment->branch_id), 404);
        $equipment->fill($request->safe()->except('branch_id'));
        $equipment->branch()->associate($context->gymOrFail()->branches()->findOrFail($request->integer('branch_id')));
        $equipment->save();

        return redirect()->route('gym.fitness-center.equipment.index')->with('status', 'Equipment saved.');
    }

    public function destroy(Equipment $equipment, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $equipment->branch_id), 404);
        $equipment->delete();

        return redirect()->route('gym.fitness-center.equipment.index')->with('status', 'Equipment deleted.');
    }
}
