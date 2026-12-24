<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAccountVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'name' => ['required', 'string', 'max:255'], 'contact_name' => ['required', 'string', 'max:255'],
            'phone_one' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9 ()-]+$/'],
            'phone_two' => ['nullable', 'string', 'max:30', 'regex:/^[+0-9 ()-]+$/'],
            'gst_number' => ['nullable', 'string', 'max:30'], 'note' => ['required', 'string', 'max:3000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
