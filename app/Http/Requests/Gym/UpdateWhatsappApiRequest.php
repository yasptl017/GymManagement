<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWhatsappApiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Trim pasted values; a pasted token often carries spaces or line breaks.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(collect(['phone_number_id', 'business_account_id', 'access_token', 'api_version'])
            ->mapWithKeys(fn (string $field): array => [$field => $this->filled($field) ? preg_replace('/\s+/', '', $this->string($field)->toString()) : null])
            ->all());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $hasSavedToken = filled(app(BranchContext::class)->gym()?->whatsappSetting?->access_token);

        return [
            'phone_number_id' => ['required', 'string', 'regex:/^\d{6,32}$/'],
            'business_account_id' => ['nullable', 'string', 'regex:/^\d{6,32}$/'],
            'access_token' => [$hasSavedToken ? 'nullable' : 'required', 'string', 'min:20', 'max:1024'],
            'api_version' => ['required', 'string', 'regex:/^v\d{1,2}\.\d$/'],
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
            'phone_number_id.regex' => 'The phone number ID is the long number shown under API Setup, not your phone number.',
            'business_account_id.regex' => 'The WhatsApp Business Account ID should contain only digits.',
            'api_version.regex' => 'The API version looks like v23.0.',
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
            'phone_number_id' => 'phone number ID',
            'business_account_id' => 'WhatsApp Business Account ID',
            'access_token' => 'permanent access token',
            'api_version' => 'API version',
        ];
    }

    /**
     * The credentials to save; an empty token field keeps the saved token.
     *
     * @return array<string, string|null>
     */
    public function credentials(): array
    {
        return array_filter($this->validated(), fn (?string $value, string $field): bool => $field !== 'access_token' || filled($value), ARRAY_FILTER_USE_BOTH);
    }
}
