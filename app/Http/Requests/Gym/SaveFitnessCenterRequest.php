<?php

namespace App\Http\Requests\Gym;

use App\Models\Branch;
use App\Support\BranchContext;
use App\Support\FitnessCenterOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFitnessCenterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $gym = app(BranchContext::class)->gym();
        $center = $this->route('center');
        abort_if($gym !== null && $center instanceof Branch && $center->gym_id !== $gym->id, 404);

        return $gym !== null;
    }

    /**
     * The wizard step being saved; a new center always starts with step 1.
     */
    public function step(): int
    {
        if ($this->route('center') === null) {
            return 1;
        }

        return min(max($this->integer('step', 1), 1), count(FitnessCenterOptions::CENTER_STEPS));
    }

    public function wantsNextStep(): bool
    {
        return $this->input('action') === 'next';
    }

    /**
     * Fields of the branch login options, offered only when a center is created.
     */
    public const array ACCESS_FIELDS = ['separate_login', 'private_data', 'login_on_switch', 'login_name', 'login_email', 'login_password', 'login_password_confirmation'];

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('login_email'))) {
            $this->merge(['login_email' => strtolower(trim($this->input('login_email')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...$this->stepRules(), ...($this->route('center') === null ? $this->accessRules() : [])];
    }

    /**
     * Rules for the optional branch login: a separate account for the branch, which a private branch
     * and a branch that asks for its login on every switch both need.
     *
     * @return array<string, mixed>
     */
    private function accessRules(): array
    {
        return [
            'separate_login' => ['nullable', 'boolean', 'accepted_if:private_data,1', 'accepted_if:login_on_switch,1'],
            'private_data' => ['nullable', 'boolean'],
            'login_on_switch' => ['nullable', 'boolean'],
            'login_name' => ['nullable', 'required_if_accepted:separate_login', 'string', 'max:255'],
            'login_email' => ['nullable', 'required_if_accepted:separate_login', 'email', 'max:255', Rule::unique('users', 'email')],
            'login_password' => ['nullable', 'required_if_accepted:separate_login', 'string', 'min:8', 'max:255', 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['separate_login.accepted_if' => 'A private branch, or one that asks for its login when switching, needs a separate login.'];
    }

    /**
     * The chosen branch login options, or null when the branch shares the gym's logins.
     *
     * @return array{private: bool, login_on_switch: bool, name: string, email: string, password: string}|null
     */
    public function accessOptions(): ?array
    {
        if ($this->route('center') !== null || ! $this->boolean('separate_login')) {
            return null;
        }

        return [
            'private' => $this->boolean('private_data'),
            'login_on_switch' => $this->boolean('login_on_switch'),
            'name' => $this->validated('login_name'),
            'email' => $this->validated('login_email'),
            'password' => $this->validated('login_password'),
        ];
    }

    /** @return array<string, mixed> */
    private function stepRules(): array
    {
        return match ($this->step()) {
            1 => [
                'name' => ['required', 'string', 'max:200'],
                'tagline' => ['nullable', 'string', 'max:200'],
                'description' => ['nullable', 'string', 'max:5000'],
                'categories' => ['required', 'array', 'min:1'],
                'categories.*' => ['string', 'distinct', Rule::in([...FitnessCenterOptions::CATEGORIES, ...FitnessCenterOptions::CUSTOM_CATEGORIES])],
                'facilities' => ['required', 'array', 'min:1'],
                'facilities.*' => ['string', 'distinct', Rule::in(FitnessCenterOptions::FACILITIES)],
                'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['required', 'string', 'max:32'],
                'landline' => ['nullable', 'string', 'max:32'],
            ],
            2 => [
                'address_line1' => ['required', 'string', 'max:255'],
                'address_line2' => ['required', 'string', 'max:255'],
                'locality' => ['required', 'string', 'max:255'],
                'landmark' => ['nullable', 'string', 'max:255'],
                'city' => ['required', 'string', 'max:200'],
                'state' => ['required', 'string', 'max:100'],
                'country' => ['required', 'string', 'max:100'],
                'pincode' => ['required', 'string', 'max:20'],
            ],
            3 => [
                'working_days' => ['required', 'array', 'min:1'],
                'working_days.*' => ['string', 'distinct', Rule::in(FitnessCenterOptions::DAYS)],
                'sessions' => ['array'],
                'sessions.1.from' => ['required', 'date_format:H:i'],
                'sessions.1.to' => ['required', 'date_format:H:i', 'different:sessions.1.from'],
                'sessions.1.gender' => ['required', Rule::in(array_keys(FitnessCenterOptions::SESSION_GENDERS))],
                'sessions.2.from' => ['nullable', 'required_with:sessions.2.to', 'date_format:H:i'],
                'sessions.2.to' => ['nullable', 'required_with:sessions.2.from', 'date_format:H:i', 'different:sessions.2.from'],
                'sessions.2.gender' => ['nullable', Rule::in(array_keys(FitnessCenterOptions::SESSION_GENDERS))],
                'sessions.3.from' => ['nullable', 'required_with:sessions.3.to', 'date_format:H:i'],
                'sessions.3.to' => ['nullable', 'required_with:sessions.3.from', 'date_format:H:i', 'different:sessions.3.from'],
                'sessions.3.gender' => ['nullable', Rule::in(array_keys(FitnessCenterOptions::SESSION_GENDERS))],
            ],
            default => [
                'company_name' => ['required', 'string', 'max:200'],
                'billing_address_one' => ['required', 'string', 'max:255'],
                'billing_address_two' => ['required', 'string', 'max:255'],
                'billing_city' => ['required', 'string', 'max:100'],
                'billing_state' => ['required', 'string', 'max:100'],
                'billing_pincode' => ['required', 'string', 'max:20'],
                'billing_country' => ['required', 'string', 'max:100'],
                'pan' => ['nullable', 'string', 'max:20'],
                'gst_registered' => ['required', 'boolean'],
                'gst_number' => ['nullable', 'required_if:gst_registered,1', 'string', 'max:50'],
                'account_number' => ['nullable', 'string', 'max:50'],
                'account_holder' => ['nullable', 'string', 'max:200'],
                'ifsc_code' => ['nullable', 'string', 'max:20'],
                'bank_name' => ['nullable', 'string', 'max:200'],
                'bank_branch' => ['nullable', 'string', 'max:200'],
                'owner_name' => ['required', 'string', 'max:200'],
                'owner_email' => ['required', 'email', 'max:255'],
                'owner_mobile' => ['nullable', 'string', 'max:32'],
                'manager_name' => ['nullable', 'string', 'max:200'],
                'manager_email' => ['nullable', 'email', 'max:255'],
                'manager_mobile' => ['nullable', 'string', 'max:32'],
                'support_email' => ['required', 'email', 'max:255'],
                'support_mobile' => ['nullable', 'string', 'max:32'],
            ],
        };
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'phone' => 'mobile', 'address_line1' => 'address line 1', 'address_line2' => 'address line 2',
            'sessions.1.from' => 'session 1 from time', 'sessions.1.to' => 'session 1 to time', 'sessions.1.gender' => 'session 1 gender',
            'sessions.2.from' => 'session 2 from time', 'sessions.2.to' => 'session 2 to time',
            'sessions.3.from' => 'session 3 from time', 'sessions.3.to' => 'session 3 to time',
            'pan' => 'company PAN', 'gst_registered' => 'GST registered', 'gst_number' => 'GST number',
            'login_name' => 'login name', 'login_email' => 'login email', 'login_password' => 'login password',
        ];
    }

    /**
     * Columns of the branches table filled by this step.
     *
     * @return array<string, mixed>
     */
    public function branchAttributes(): array
    {
        $data = $this->validated();

        return match ($this->step()) {
            1 => ['name' => $data['name'], 'phone' => $data['phone']],
            2 => [
                'city' => $data['city'],
                'address' => mb_substr(implode(', ', array_filter([$data['address_line1'], $data['address_line2'], $data['locality']])), 0, 255),
            ],
            default => [],
        };
    }

    /**
     * Profile values saved by this step; merged into the center's existing profile.
     *
     * @return array<string, mixed>
     */
    public function profileAttributes(): array
    {
        $data = $this->validated();

        if ($this->step() === 3) {
            $sessions = [];
            foreach (range(1, FitnessCenterOptions::SESSIONS) as $number) {
                $session = $data['sessions'][$number] ?? [];
                if (! empty($session['from']) && ! empty($session['to'])) {
                    $sessions[$number] = ['from' => $session['from'], 'to' => $session['to'], 'gender' => $session['gender'] ?? 'unisex'];
                }
            }

            return ['working_days' => array_values(array_intersect(FitnessCenterOptions::DAYS, $data['working_days'])), 'sessions' => $sessions];
        }

        $profile = collect($data)->except(['name', 'phone', 'city', ...self::ACCESS_FIELDS])->all();
        if ($this->step() === 4) {
            $profile['gst_registered'] = $this->boolean('gst_registered');
            $profile['gst_number'] = $profile['gst_registered'] ? $profile['gst_number'] : null;
        }

        return $profile;
    }
}
