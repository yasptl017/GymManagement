<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveBiometricDeviceRequest;
use App\Models\BiometricDevice;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BiometricDeviceController extends Controller
{
    public function index(Request $request, BranchContext $context): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'edit' => ['nullable', 'integer'],

        ]);
        $query = BiometricDevice::query()->whereIn('branch_id', $context->inScope()->pluck('id'));
        $editing = $request->filled('edit') ? (clone $query)->findOrFail($request->integer('edit')) : null;
        $items = $query->with('branch')
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('serial_number', 'like', '%'.$search.'%')))

            ->latest()->paginate(20)->withQueryString();

        return view('gym.fitness-center.devices', ['items' => $items, 'editing' => $editing, 'branches' => $context->branches(), 'selectedBranch' => $context->selected()]);
    }

    public function store(SaveBiometricDeviceRequest $request, BranchContext $context): RedirectResponse
    {
        $item = new BiometricDevice($request->safe()->except('branch_id'));
        $item->branch()->associate($context->gymOrFail()->branches()->findOrFail($request->integer('branch_id')));
        $item->save();

        return redirect()->route('gym.fitness-center.devices.index')->with('status', 'Device added.');
    }

    public function update(SaveBiometricDeviceRequest $request, BiometricDevice $device, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $device->branch_id), 404);
        $device->fill($request->safe()->except('branch_id'));
        $device->branch()->associate($context->gymOrFail()->branches()->findOrFail($request->integer('branch_id')));
        $device->save();

        return redirect()->route('gym.fitness-center.devices.index')->with('status', 'Device saved.');
    }

    public function destroy(BiometricDevice $device, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $device->branch_id), 404);
        $device->delete();

        return redirect()->route('gym.fitness-center.devices.index')->with('status', 'Device deleted.');
    }
}
