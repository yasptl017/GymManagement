<?php

namespace App\Http\Requests\Gym;

use App\Models\Enquiry;
use App\Support\BranchContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A client's weight and body fat on one day, recorded from the Weight Loss Analysis page.
 */
class StoreClientMeasurementRequest extends FormRequest
{
    private ?Enquiry $client = null;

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
            'client_code' => ['required', 'string', 'max:30'],
            'measured_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'weight_kg' => ['nullable', 'required_without:body_fat', 'numeric', 'min:1', 'max:500'],
            'body_fat' => ['nullable', 'numeric', 'min:1', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->has('client_code')) {
                return;
            }

            $id = Enquiry::idFromCode((string) $this->input('client_code'));
            $this->client = $id === null ? null : Enquiry::query()->active()
                ->whereIn('branch_id', app(BranchContext::class)->inScope()->pluck('id'))->find($id);

            if ($this->client === null) {
                $validator->errors()->add('client_code', 'No client of this branch has this code.');
            }
        }];
    }

    /**
     * The client being measured.
     */
    public function client(): Enquiry
    {
        return $this->client;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['client_code' => 'client code', 'measured_on' => 'measurement date', 'weight_kg' => 'weight', 'body_fat' => 'body fat'];
    }
}
