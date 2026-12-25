<?php

namespace App\Http\Requests\Gym;

use App\Models\CatalogItem;
use App\Models\Enquiry;
use App\Support\BranchContext;
use App\Support\CatalogOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCatalogItemRequest extends FormRequest
{
    /**
     * The clients that the customer code fields point to, by field.
     *
     * @var array<string, Enquiry>
     */
    private array $clients = [];

    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function fields(): array
    {
        return CatalogOptions::definition((string) $this->route('kind'))['fields'];
    }

    /**
     * Unticked checkboxes are sent as nothing; customer codes are kept in capitals without spaces.
     */
    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach ($this->fields() as $key => $field) {
            if ($field['type'] === 'boolean') {
                $merge[$key] = $this->boolean($key);
            }
            if ($field['type'] === 'client' && $this->filled($key)) {
                $merge[$key] = $this->string($key)->replaceMatches('/\s+/', '')->upper()->toString();
            }
        }
        $this->merge($merge);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $context = app(BranchContext::class);
        $branchIds = $context->branches()->pluck('id')->all();
        $rules = ['branch_id' => ['required', 'integer', Rule::in($branchIds)]];
        foreach ($this->fields() as $key => $field) {
            $presence = ($field['required'] ?? false) ? 'required' : 'nullable';
            $rules[$key] = match ($field['type']) {
                'textarea' => [$presence, 'string', 'max:'.($field['max'] ?? 5000)],
                'number' => [$presence, 'numeric', 'min:0', 'max:9999999999.99', ...(isset($field['max_field']) ? ['lte:'.$field['max_field']] : [])],
                'integer' => [$presence, 'integer', 'min:0', 'max:1000000'],
                'date' => [$presence, 'date_format:Y-m-d', ...(isset($field['after']) ? ['after_or_equal:'.$field['after']] : [])],
                'datetime' => [$presence, 'date_format:Y-m-d\TH:i', ...(isset($field['after']) ? ['after:'.$field['after']] : [])],
                'select' => [$presence, Rule::in(array_map('strval', array_keys(CatalogOptions::options($field))))],
                'multiselect' => [$presence, 'array', 'max:100'],
                'boolean' => ['boolean'],
                'url' => [$presence, 'url:https,http', 'max:500'],
                'email' => [$presence, 'email', 'max:200'],
                'tel' => [$presence, 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'trainer' => [$presence, 'integer', Rule::in($context->trainers()->pluck('id')->all())],
                'client' => [$presence, 'string', 'max:32', 'regex:/^(ENQ-?)?\d+$/'],
                'parent' => [$presence, 'integer', Rule::exists('catalog_items', 'id')->where('kind', $field['parent'])->whereIn('branch_id', $branchIds)],
                default => [$presence, 'string', 'max:'.($field['max'] ?? 200)],
            };
            if ($field['type'] === 'multiselect') {
                $rules[$key.'.*'] = ['integer', 'distinct', Rule::in($branchIds)];
            }
        }

        return $rules;
    }

    /**
     * A customer code must name a client of the chosen fitness center.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->fields() as $key => $field) {
                    if ($field['type'] !== 'client' || ! $this->filled($key) || $validator->errors()->has($key) || $validator->errors()->has('branch_id')) {
                        continue;
                    }
                    $client = Enquiry::query()->whereKey(Enquiry::idFromCode((string) $this->input($key)))->where('branch_id', $this->integer('branch_id'))->first();
                    $client ? $this->clients[$key] = $client : $validator->errors()->add($key, 'No client of this fitness center has this code.');
                }
            },
        ];
    }

    public function client(string $key): ?Enquiry
    {
        return $this->clients[$key] ?? null;
    }

    /**
     * The chosen parent item, which must sit in the same fitness center as the item.
     */
    public function parentItem(string $key): ?CatalogItem
    {
        return $this->filled($key) ? CatalogItem::query()->whereKey($this->integer($key))->where('branch_id', $this->integer('branch_id'))->first() : null;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['branch_id' => 'fitness center', ...collect($this->fields())->map(fn (array $field): string => strtolower($field['label']))->all()];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['regex' => 'Enter a valid :attribute.', 'received_amount.lte' => 'The received amount cannot be more than the total price.'];
    }
}
