<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBiometricDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'name' => ['required', 'string', 'max:200'],
            'serial_number' => ['required', 'string', 'max:100', Rule::unique('biometric_devices')->where('branch_id', $this->integer('branch_id'))->ignore($this->route('device'))],
            'device_type' => ['required', Rule::in(['finger', 'face', 'face_finger'])],
            'storage_types' => ['required', 'array', 'min:1', 'max:3'],
            'storage_types.*' => ['required', 'distinct', Rule::in(['customers', 'trainers', 'staff'])],
            'expiry_rule' => ['required', 'boolean'],
            'server' => ['required', Rule::in(['etime', 'epush'])],
        ];
    }
}
