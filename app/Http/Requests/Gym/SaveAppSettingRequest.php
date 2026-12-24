<?php

namespace App\Http\Requests\Gym;

use App\Support\AppSettingOptions;
use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAppSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $page = $this->route('page');
        $fields = AppSettingOptions::fields($page);
        $rules = ['branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())]];
        foreach ($fields as $name => $field) {
            $rules[$name] = match ($field['type']) {
                'boolean' => ['sometimes', 'boolean'],
                'select' => ['nullable', Rule::in(array_keys($field['options']))],
                'url' => ['nullable', 'url:http,https', 'max:2048'],
                'tel' => ['nullable', 'string', 'regex:/^\\+?[0-9 ()-]{7,25}$/'],
                'file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
                'textarea' => ['nullable', 'string', 'max:20000'],
                default => ['nullable', 'string', 'max:150'],
            };
        }
        if ($page === 'measurements') {
            $rules['measurements'] = ['required', 'array:'.implode(',', array_keys(AppSettingOptions::MEASUREMENTS))];
            foreach (AppSettingOptions::MEASUREMENTS as $key => $label) {
                $rules['measurements.'.$key] = ['sometimes', 'array:enabled,order'];
                $rules['measurements.'.$key.'.enabled'] = ['sometimes', 'boolean'];
                $rules['measurements.'.$key.'.order'] = ['nullable', 'integer', 'min:0', 'max:9999'];
            }
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        if ($this->route('page') === 'measurements') {
            $values = [];
            foreach (AppSettingOptions::MEASUREMENTS as $key => $label) {
                $values[$key] = ['enabled' => $this->boolean('measurements.'.$key.'.enabled'), 'order' => $this->integer('measurements.'.$key.'.order')];
            }

            return $values;
        }
        $values = [];
        foreach (AppSettingOptions::fields($this->route('page')) as $name => $field) {
            if ($field['type'] !== 'file') {
                $values[$name] = $field['type'] === 'boolean' ? $this->boolean($name) : $this->validated($name);
            }
        }

        return $values;
    }
}
