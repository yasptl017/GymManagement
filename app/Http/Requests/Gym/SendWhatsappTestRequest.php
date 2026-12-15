<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendWhatsappTestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'test_phone' => ['required', 'string', 'regex:/^\+?[\d\s()-]{10,20}$/'],
            'test_template' => ['required', 'string', 'regex:/^[a-z0-9_]{1,512}$/'],
            'test_language' => ['required', 'string', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'test_phone.regex' => 'Enter a mobile number with its country code, e.g. +91 98250 11224.',
            'test_template.regex' => 'Template names use lowercase letters, numbers and underscores, e.g. hello_world.',
            'test_language.regex' => 'The language code looks like en_US or en.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'test_phone' => 'mobile number',
            'test_template' => 'template name',
            'test_language' => 'language code',
        ];
    }
}
