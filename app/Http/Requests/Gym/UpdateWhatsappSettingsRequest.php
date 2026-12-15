<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\WhatsappOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWhatsappSettingsRequest extends FormRequest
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
        $message = ['nullable', 'string', 'max:'.WhatsappOptions::MAX_MESSAGE_LENGTH];

        return [
            'enabled_automations' => ['nullable', 'array'],
            'enabled_automations.*' => ['string', 'distinct', Rule::in(WhatsappOptions::automationKeys())],
            'salutation' => ['required', Rule::in(WhatsappOptions::SALUTATIONS)],
            ...array_fill_keys(array_keys(WhatsappOptions::templates()), $message),
            ...array_fill_keys(array_keys(WhatsappOptions::suffixMessages()), $message),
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
            'enabled_automations.*' => 'message switch',
            ...array_map(fn (array $template): string => strtolower($template['title']), WhatsappOptions::templates()),
            ...array_map(fn (array $message): string => strtolower($message['title']).' suffix', WhatsappOptions::suffixMessages()),
        ];
    }

    /**
     * The validated settings, with switches that were left off saved as off.
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return [
            ...$this->validated(),
            'enabled_automations' => array_values($this->validated('enabled_automations') ?? []),
        ];
    }
}
