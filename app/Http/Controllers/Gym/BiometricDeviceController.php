<?php

namespace App\Http\Controllers\Gym;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gym\SaveBiometricDeviceRequest;
use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Support\BiometricSync;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

        return view('gym.fitness-center.devices', [
            'items' => $items, 'editing' => $editing, 'branches' => $context->branches(), 'selectedBranch' => $context->selected(),
            'deviceOptions' => (clone $query)->orderBy('name')->pluck('name', 'id')->all(),
            'commandLog' => BiometricCommand::query()->whereIn('biometric_device_id', (clone $query)->select('id'))
                ->with(['device:id,name', 'member:id,customer_first_name,customer_last_name'])->latest('id')->limit(20)->get(),
        ]);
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

    /**
     * Perform Device Operations: clear logs, restart, reset the log stamp or unblock active members.
     */
    public function operate(Request $request, BranchContext $context): RedirectResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'integer'],
            'operation' => ['required', Rule::in(array_keys(BiometricSync::DEVICE_OPERATIONS))],
        ]);
        $device = BiometricDevice::query()->whereIn('branch_id', $context->branches()->pluck('id'))->findOrFail($data['device_id']);
        $count = BiometricSync::operate($device, $data['operation'], $request->user());
        $label = BiometricSync::DEVICE_OPERATIONS[$data['operation']];

        return redirect()->route('gym.fitness-center.devices.index')->with('status', match ($data['operation']) {
            'reset_op_stamp' => $label.' done: '.$device->name.' uploads its logs again at its next connection.',
            'unblock_active' => $count.' active '.Str::plural('member', $count).' queued to be unblocked on '.$device->name.'.',
            default => $label.' queued for '.$device->name.'.',
        });
    }

    public function destroy(BiometricDevice $device, BranchContext $context): RedirectResponse
    {
        abort_unless($context->branches()->contains('id', $device->branch_id), 404);
        $device->delete();

        return redirect()->route('gym.fitness-center.devices.index')->with('status', 'Device deleted.');
    }
}
