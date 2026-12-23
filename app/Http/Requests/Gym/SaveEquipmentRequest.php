<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEquipmentRequest extends FormRequest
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
            'serial_number' => ['required', 'string', 'max:100', Rule::unique('equipment')->where('branch_id', $this->integer('branch_id'))->ignore($this->route('equipment'))],
            'purchased_on' => ['required', 'date_format:Y-m-d'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'warranty_expires_on' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('purchased_on'), 'after_or_equal:purchased_on')],
            'next_service_on' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(['working', 'faulty', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
