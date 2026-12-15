<?php

namespace App\Http\Requests\Gym;

use App\Models\User;
use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use App\Support\TrainerOptions;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the Add Trainer and Edit Trainer forms.
 */
class SaveTrainerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Normalise names, phone numbers and Yes / No fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $branches = app(BranchContext::class)->branches();
        $countryCode = preg_replace('/[^\d]/', '', (string) $this->input('country_code'));
        $permissions = (array) $this->input('permissions', []);

        $this->merge([
            'branch_id' => $this->input('branch_id') ?: ($branches->count() === 1 ? $branches->first()->id : null),
            'first_name' => $this->squished('first_name'),
            'last_name' => $this->squished('last_name'),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'country_code' => $countryCode === '' ? null : '+'.$countryCode,
            'mobile' => $this->filled('mobile') ? preg_replace('/\s+/', '', (string) $this->input('mobile')) : null,
            'show_in_app' => $this->boolean('show_in_app'),
            'permissions' => collect(TrainerOptions::APP_PERMISSIONS)
                ->mapWithKeys(fn (array $permission, string $key): array => [$key => filter_var($permissions[$key] ?? false, FILTER_VALIDATE_BOOLEAN)])
                ->all(),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|Closure|array<mixed>|string>
     */
    public function rules(): array
    {
        $trainer = $this->route('trainer');
        $text = fn (int $max): array => ['nullable', 'string', "max:{$max}"];

        return [
            'branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($trainer instanceof User ? $trainer->id : null)],
            'password' => [$trainer instanceof User ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'country_code' => ['required', 'regex:/^\+\d{1,4}$/'],
            'mobile' => ['required', 'regex:/^\d{10}$/'],
            'emergency_phone' => ['nullable', 'regex:/^\+?[\d\s-]{6,20}$/'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'gender' => ['required', Rule::in(array_keys(EnquiryOptions::for('gender')))],
            'experience_years' => ['nullable', 'numeric', 'min:0', 'max:60'],
            'client_limit' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'show_in_app' => ['boolean'],
            'service_type' => ['required', Rule::in(TrainerOptions::keys('service_type'))],
            'employee_type' => ['required', Rule::in(TrainerOptions::keys('employee_type'))],
            'shifts' => ['nullable', 'array:'.implode(',', TrainerOptions::keys('day'))],
            'shifts.*' => ['array', 'max:'.TrainerOptions::SHIFTS_PER_DAY],
            'shifts.*.*' => ['array:from,to'],
            'shifts.*.*.from' => ['nullable', 'date_format:H:i'],
            'shifts.*.*.to' => ['nullable', 'date_format:H:i'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['string', 'distinct', Rule::in(array_keys(TrainerOptions::categories()))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'permissions' => ['array'],
            'permissions.*' => ['boolean'],
            'street1' => $text(200),
            'street2' => $text(200),
            'city' => $text(100),
            'state' => $text(100),
            'country' => $text(100),
            'pincode' => ['nullable', 'regex:/^\d{4,10}$/'],
        ];
    }

    /**
     * Each shift needs both times, with "to" after "from".
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['shifts', 'shifts.*'])) {
                    return;
                }

                foreach ((array) $this->input('shifts', []) as $day => $shifts) {
                    foreach ((array) $shifts as $index => $shift) {
                        $from = $shift['from'] ?? null;
                        $to = $shift['to'] ?? null;
                        $label = TrainerOptions::label('day', $day).' shift '.((int) $index + 1);

                        if (blank($from) !== blank($to)) {
                            $validator->errors()->add("shifts.{$day}.{$index}.to", "{$label}: enter both the From and To times.");
                        } elseif (filled($from) && $to <= $from) {
                            $validator->errors()->add("shifts.{$day}.{$index}.to", "{$label}: the To time must be after the From time.");
                        }
                    }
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
            'first_name.required' => 'Please enter trainer first name.',
            'last_name.required' => 'Please enter trainer last name.',
            'email.unique' => 'This email address is already used by another account.',
            'mobile.regex' => 'Enter a 10 digit mobile number without spaces.',
            'country_code.regex' => 'Enter a country code such as +91.',
            'date_of_birth.before' => 'The date of birth must be in the past.',
            'categories.required' => 'Select at least one category the trainer trains in.',
            'employee_type.required' => 'Select the employee type.',
            'pincode.regex' => 'Enter a valid pincode.',
            'emergency_phone.regex' => 'Enter a valid phone number.',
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
            'experience_years' => 'trainer experience',
            'client_limit' => 'trainer client limit',
            'service_type' => 'trainer service type',
            'categories.*' => 'category',
            'photo' => 'trainer profile picture',
            'shifts.*.*.from' => 'shift from time',
            'shifts.*.*.to' => 'shift to time',
        ];
    }

    /**
     * The validated details as TrainerProfile attributes.
     *
     * @return array<string, mixed>
     */
    public function profileAttributes(): array
    {
        $attributes = $this->safe()->except(['branch_id', 'email', 'password', 'shifts', 'photo', 'permissions']);
        $attributes['categories'] = array_values($attributes['categories']);
        $attributes['working_hours'] = $this->workingHours();
        $attributes['app_permissions'] = $this->appPermissions();

        return $attributes;
    }

    /**
     * The validated login details as User attributes; the password only when one was entered.
     *
     * @return array{name: string, email: string, password?: string}
     */
    public function userAttributes(): array
    {
        $attributes = [
            'name' => $this->validated('first_name').' '.$this->validated('last_name'),
            'email' => $this->validated('email'),
        ];

        if (filled($this->validated('password'))) {
            $attributes['password'] = $this->validated('password');
        }

        return $attributes;
    }

    /**
     * Filled shifts by day, in day order, e.g. ["monday" => [["from" => "06:00", "to" => "10:00"]]].
     *
     * @return array<string, list<array{from: string, to: string}>>
     */
    public function workingHours(): array
    {
        $shifts = $this->validated('shifts') ?? [];

        return collect(TrainerOptions::keys('day'))
            ->mapWithKeys(fn (string $day): array => [$day => collect($shifts[$day] ?? [])
                ->filter(fn (array $shift): bool => filled($shift['from'] ?? null))
                ->map(fn (array $shift): array => ['from' => $shift['from'], 'to' => $shift['to']])
                ->values()
                ->all()])
            ->filter()
            ->all();
    }

    /**
     * Coach App permissions, switching on "view" for every "create" that is on.
     *
     * @return array<string, bool>
     */
    public function appPermissions(): array
    {
        $permissions = $this->validated('permissions');

        foreach (TrainerOptions::PERMISSION_IMPLIES as $permission => $implied) {
            if ($permissions[$permission]) {
                $permissions[$implied] = true;
            }
        }

        return array_map('boolval', $permissions);
    }

    /**
     * A squished text input, or null when empty.
     */
    private function squished(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->squish()->toString() : null;
    }
}
