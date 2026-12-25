<?php

namespace App\Http\Requests\Admin;

use App\Support\HelpOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An FAQ added or edited by the super admin.
 */
class SaveFaqRequest extends FormRequest
{
    /**
     * Super admins only; the route middleware checks the role.
     */
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product' => ['required', Rule::in(array_keys(HelpOptions::PRODUCTS))],
            'module' => ['required', 'string', Rule::in(HelpOptions::MODULES[$this->input('product')] ?? [])],
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:5000'],
            'video_url' => ['nullable', 'url:https', 'max:500', SaveTutorialVideoRequest::playableVideo()],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }
}
