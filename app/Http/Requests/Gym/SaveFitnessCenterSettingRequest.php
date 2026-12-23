<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\FitnessCenterOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFitnessCenterSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())]];
        foreach (FitnessCenterOptions::fields($this->route('page')) as $name => $field) {
            $rules[$name] = match ($field['type']) {
                'boolean' => ['sometimes', 'boolean'],
                'number' => ['required', 'integer', 'min:'.$field['min'], 'max:'.$field['max']],
                'select' => ['required', Rule::in(array_keys($field['options']))],
                'multiselect' => ['nullable', 'array'],
                'email' => ['nullable', 'email', 'max:255'],
                'url' => ['nullable', 'url:http,https', 'max:1000'],
                'date' => ['nullable', 'date_format:Y-m-d'],
                'textarea' => ['nullable', 'string', 'max:5000'],
                'password' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:255'],
            };
            if ($field['type'] === 'multiselect') {
                $rules[$name.'.*'] = ['string', 'distinct', Rule::in(array_keys($field['options']))];
            }
            if ($field['required'] ?? false) {
                $rules[$name][0] = 'required';
            }
        }
        if ($this->route('page') === 'dlt-otp-manager') {
            $rules['customer_app_hash'][] = 'size:11';
            $rules['trainer_app_hash'][] = 'size:11';
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        $values = $this->safe()->except(['branch_id', 'vendor_auth_api_key', 'smtp_password']);
        foreach (FitnessCenterOptions::fields($this->route('page')) as $name => $field) {
            if ($field['type'] === 'boolean') {
                $values[$name] = $this->boolean($name);
            }
            if ($field['type'] === 'multiselect') {
                $values[$name] = array_values($this->validated($name) ?? []);
            }
        }

        return $values;
    }
}
