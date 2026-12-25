<?php

namespace App\Http\Requests\Admin;

use App\Support\CatalogOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'exercise_type' => ['required', Rule::in(array_keys(CatalogOptions::EXERCISE_TYPES))],
            'body_part' => ['required', Rule::in(array_keys(CatalogOptions::BODY_PARTS))],
            'video_url' => ['nullable', 'url:https,http', 'max:500'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['boolean'],
        ];
    }
}
