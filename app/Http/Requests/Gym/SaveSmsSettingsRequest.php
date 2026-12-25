<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\MessagingOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSmsSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['sender_id' => $this->filled('sender_id') ? strtoupper(trim((string) $this->input('sender_id'))) : null]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'auth_key' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9]+$/'],
            'sender_id' => ['required', 'string', 'size:6', 'regex:/^[A-Z]+$/'],
            'dlt_entity_id' => ['nullable', 'string', 'max:30', 'regex:/^\d+$/'],
            'automations' => ['nullable', 'array'],
            'automations.*' => ['string', 'distinct', Rule::in(array_keys(MessagingOptions::AUTOMATIONS))],
            'templates' => ['nullable', 'array'],
            'templates.*' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sender_id.size' => 'The sender ID (DLT header) has exactly 6 letters.',
            'sender_id.regex' => 'The sender ID (DLT header) has only letters.',
            'auth_key.regex' => 'The auth key has only letters and digits.',
            'templates.*.regex' => 'MSG91 template IDs have only letters and digits.',
        ];
    }
}
