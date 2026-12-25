<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\MessageCenter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A bulk SMS (an MSG91 DLT template) or third-party WhatsApp message to a group of clients, trainers or staff.
 */
class SendBulkMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $sms = $this->routeIs('gym.sms.*');

        return [
            'audience' => ['required', Rule::in(array_keys(MessageCenter::audiences()))],
            'body' => ['required', 'string', 'max:'.($sms ? 1000 : 4000)],
            'template_id' => [$sms ? 'required' : 'prohibited', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
            'variables' => [$sms ? 'nullable' : 'prohibited', 'array', 'max:5'],
            'variables.*' => ['nullable', 'string', 'max:100'],
            'accept_terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['accept_terms.accepted' => 'Please confirm you have read the bulk messaging terms.', 'template_id.regex' => 'MSG91 template IDs have only letters and digits.'];
    }
}
