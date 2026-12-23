<?php

namespace App\Http\Requests\Gym;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\StaffAccess;
use App\Support\StaffOptions;
use App\Support\TrainerOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app(BranchContext::class);
        $staff = $this->route('staff');
        if ($staff instanceof User) {
            abort_unless($staff->gym_id === $context->gymOrFail()->id && $staff->hasRole(UserRole::Staff) && $staff->staffProfile, 404);
            if ($this->user()->hasRole(UserRole::Staff)) {
                abort_if($staff->id === $this->user()->id || $staff->staffProfile->employee_type === 'gym_owner', 403);
            }
        }

        return $context->gym() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff instanceof User ? $staff->id : null)],
            'password' => [$staff instanceof User ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'country_code' => ['required', 'regex:/^\\+\\d{1,4}$/'],
            'mobile' => ['required', 'regex:/^\\d{10}$/'],
            'emergency_phone' => ['nullable', 'string', 'regex:/^\\+?[\\d -]{6,25}$/'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'employee_type' => ['required', Rule::in(array_keys(StaffOptions::EMPLOYEE_TYPES))],
            'designation' => ['nullable', Rule::in(array_keys(StaffOptions::DESIGNATIONS))],
            'allow_discounting' => ['required', 'boolean'],
            'only_his_clients' => ['required', 'boolean'],
            'auto_allocate_leads' => ['required', 'boolean'],
            'branch_ids' => ['required', 'array', 'min:1'],
            'branch_ids.*' => ['required', 'integer', 'distinct', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'shifts' => ['nullable', 'array:'.implode(',', TrainerOptions::keys('day'))],
            'shifts.*' => ['array', 'max:3'],
            'shifts.*.*' => ['array:from,to'],
            'shifts.*.*.from' => ['nullable', 'date_format:H:i'],
            'shifts.*.*.to' => ['nullable', 'date_format:H:i'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'basic_pay' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'pay_period' => ['required', Rule::in(['month', 'week', 'day'])],
            'deduct_absent' => ['sometimes', 'boolean'],
            'late_penalty' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'street1' => ['nullable', 'string', 'max:200'],
            'street2' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            foreach ($this->input('shifts', []) as $day => $shifts) {
                $previousEnd = null;
                foreach ($shifts as $index => $shift) {
                    $from = $shift['from'] ?? null;
                    $to = $shift['to'] ?? null;
                    if (blank($from) && blank($to)) {
                        continue;
                    }
                    if (blank($from) || blank($to) || $to <= $from || ($previousEnd !== null && $from < $previousEnd)) {
                        $validator->errors()->add("shifts.{$day}.{$index}.to", 'Enter both times, with the end after the start and no overlapping shifts.');
                    }
                    $previousEnd = $to;
                }
            }
            if ($this->user()->hasRole(UserRole::Staff)) {
                $access = app(StaffAccess::class);
                $profile = $this->user()->staffProfile;
                if ($this->input('employee_type') === 'gym_owner' || array_diff($access->permissionsFor($this->input('employee_type')), $access->permissionsFor($profile->employee_type))) {
                    $validator->errors()->add('employee_type', 'Only the gym owner can grant access beyond your own permissions.');
                }
                if (($this->boolean('allow_discounting') && ! $profile->allow_discounting) || (! $this->boolean('only_his_clients') && $profile->only_his_clients)) {
                    $validator->errors()->add('employee_type', 'Only the gym owner can grant these account permissions.');
                }
            }
        }];
    }

    /** @return array<string, mixed> */
    public function profileAttributes(): array
    {
        $data = $this->safe()->except(['email', 'password', 'branch_ids', 'shifts', 'photo']);
        $data['working_hours'] = collect($this->validated('shifts', []))->map(fn (array $shifts): array =>
            array_values(array_filter($shifts, fn (array $shift): bool => filled($shift['from'] ?? null)))
        )->filter()->all();
        $data['basic_pay'] = $data['basic_pay'] ?? 0;
        $data['late_penalty'] = $data['late_penalty'] ?? 0;
        $data['deduct_absent'] = $this->boolean('deduct_absent');

        return $data;
    }

    /** @return array{name: string, email: string, password?: string} */
    public function userAttributes(): array
    {
        $data = ['name' => $this->validated('first_name').' '.$this->validated('last_name'), 'email' => $this->validated('email')];
        if ($this->filled('password')) {
            $data['password'] = $this->validated('password');
        }

        return $data;
    }
}
