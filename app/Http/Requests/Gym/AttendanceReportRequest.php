<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('gender'))) {
            $this->merge(['gender' => array_values(array_filter($this->input('gender'), fn ($value): bool => $value !== null && $value !== ''))]);
        }
        $period = $this->input('period', 'custom');
        $days = ['3' => 3, '7' => 7, '14' => 14];
        if (is_scalar($period) && isset($days[$period])) {
            $this->merge(['from' => today()->subDays($days[$period])->toDateString(), 'to' => today()->toDateString()]);
        } else {
            // Like the reference panel, a custom range starts on today.
            $this->merge(['from' => $this->input('from') ?: today()->toDateString(), 'to' => $this->input('to') ?: today()->toDateString()]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $gym = app(BranchContext::class)->gymOrFail();

        return [
            'search' => ['nullable', 'string', 'max:150'],
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'period' => ['nullable', Rule::in(['3', '7', '14', 'custom'])],
            'report' => ['nullable', Rule::in(['trainer_attendance', 'staff_attendance', 'multi_gym_attendance'])],
            'entity' => ['nullable', 'integer', 'min:1'],
            'all_data' => ['nullable', 'boolean'],
            'gender' => ['nullable', 'array', 'max:3'],
            'gender.*' => [Rule::in(['male', 'female', 'other'])],
            'daypart' => ['nullable', 'array', 'max:3'],
            'daypart.*' => [Rule::in(['morning', 'afternoon', 'evening'])],
            'age' => ['nullable', 'array', 'max:5'],
            'age.*' => [Rule::in(['18-24', '25-34', '35-44', '45-54', '55-64'])],
            'level' => ['nullable', 'array', 'max:3'],
            'level.*' => [Rule::in([1, 2, 3])],
            'subscription_status' => ['nullable', 'array', 'max:2'],
            'subscription_status.*' => [Rule::in(['active', 'inactive'])],
            'present_checkin' => ['nullable', 'array', 'max:3'],
            'present_checkin.*' => [Rule::in(['expired', 'about_to_expire', 'balance_due'])],
            'current_traffic' => ['nullable', 'boolean'],
            'not_visit_2_weeks' => ['nullable', 'boolean'],
            'irregular_by_date' => ['nullable', 'boolean'],
            'irregular_member' => ['nullable', 'boolean'],
            'visit_2_weeks' => ['nullable', 'boolean'],
            'balance_payment' => ['nullable', 'boolean'],
            'category' => ['nullable', 'string', 'max:100'],
            'membership_plan' => ['nullable', 'integer', Rule::exists('membership_plans', 'id')->where('gym_id', $gym->id)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
