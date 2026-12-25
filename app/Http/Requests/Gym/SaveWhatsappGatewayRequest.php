<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;

class SaveWhatsappGatewayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'instance_id' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9]+$/'],
            'token' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9]+$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['instance_id.regex' => 'The instance ID has only letters and digits, e.g. instance12345.', 'token.regex' => 'The token has only letters and digits.'];
    }
}
