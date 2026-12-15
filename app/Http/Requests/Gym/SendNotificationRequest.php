<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\NotificationAudience;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendNotificationRequest extends FormRequest
{
    /**
     * The longest message body, as in a single SMS.
     */
    public const int MAX_BODY_LENGTH = 160;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Tidy the title and body before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => $this->filled('title') ? $this->string('title')->squish()->toString() : null,
            'body' => $this->filled('body') ? $this->string('body')->trim()->replace("\r\n", "\n")->toString() : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_group' => ['required', Rule::in(array_keys(NotificationAudience::GROUPS))],
            'fitness_category' => ['nullable', Rule::in(array_keys(NotificationAudience::fitnessCategories()))],
            'title' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:'.self::MAX_BODY_LENGTH],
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
            'title.required' => 'Please enter the message title.',
            'body.required' => 'Please enter the message body.',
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
            'user_group' => 'group of users',
            'fitness_category' => 'fitness category',
            'title' => 'message title',
            'body' => 'message body',
        ];
    }
}
