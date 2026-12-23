<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCenterFeedbackRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'max:200'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'feedback' => ['required', 'string', 'max:10000'],
            'submitted_at' => ['required', 'date_format:Y-m-d\\TH:i'],
        ];
    }
}
