<?php

namespace App\Http\Requests\Gym;

use App\Models\Enquiry;
use App\Support\AppointmentOptions;
use App\Support\BranchContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAppointmentRequest extends FormRequest
{
    /**
     * The enquiry an ENQ- customer code points to, found during validation.
     */
    private ?Enquiry $enquiry = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Customer codes are stored in capitals without spaces.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_code' => $this->filled('customer_code') ? $this->string('customer_code')->replaceMatches('/\s+/', '')->upper()->toString() : null,
            'notify_client' => $this->boolean('notify_client'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $branchContext = app(BranchContext::class);

        return [
            'branch_id' => ['required', 'integer', Rule::in($branchContext->branches()->pluck('id')->all())],
            'status' => ['required', Rule::in(AppointmentOptions::keys('status'))],
            'purpose' => ['required', Rule::in(AppointmentOptions::keys('purpose'))],
            'comments' => ['required', 'string', 'max:1000'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'customer_code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9-]+$/'],
            'handled_by_id' => ['required', 'integer', Rule::in($branchContext->employees()->pluck('id')->all())],
            'room_no' => ['nullable', 'string', 'max:32'],
            'notify_client' => ['boolean'],
        ];
    }

    /**
     * An enquiry code (ENQ-000042) must belong to one of the gym's enquiries.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $code = $this->input('customer_code');

                if ($validator->errors()->has('customer_code') || ! preg_match('/^ENQ-?0*(\d+)$/', (string) $code, $matches)) {
                    return;
                }

                $this->enquiry = Enquiry::query()
                    ->whereKey((int) $matches[1])
                    ->whereIn('branch_id', app(BranchContext::class)->branches()->pluck('id'))
                    ->first();

                if ($this->enquiry === null) {
                    $validator->errors()->add('customer_code', 'No enquiry has this code. Use Lookup enquiry code to find it.');
                }
            },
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
            'comments.required' => 'Please add comments for the appointment.',
            'end_time.after' => 'The end time must be after the start time.',
            'customer_code.required' => 'Please enter the customer code.',
            'customer_code.regex' => 'Customer codes look like M-01101 or ENQ-000042.',
            'handled_by_id.required' => 'Choose who the appointment is with.',
            'handled_by_id.in' => 'Choose someone from your team.',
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
            'branch_id' => 'branch',
            'appointment_date' => 'appointment date',
            'start_time' => 'start time',
            'end_time' => 'end time',
            'customer_code' => 'customer code',
            'handled_by_id' => 'appointment with',
            'room_no' => 'room no.',
        ];
    }

    /**
     * The validated appointment, without its branch.
     *
     * @return array<string, mixed>
     */
    public function appointmentAttributes(): array
    {
        return $this->safe()->except('branch_id');
    }

    /**
     * The enquiry the customer code belongs to, if it is an enquiry code.
     */
    public function enquiry(): ?Enquiry
    {
        return $this->enquiry;
    }
}
