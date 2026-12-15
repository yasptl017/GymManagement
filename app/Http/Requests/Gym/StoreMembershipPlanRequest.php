<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use App\Support\MembershipPlanOptions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMembershipPlanRequest extends FormRequest
{
    /**
     * Yes / No and tick-box fields, stored as booleans.
     *
     * @var list<string>
     */
    private const array FLAGS = [
        'show_in_app', 'restrict_buy_in_app', 'allow_class_booking_in_app', 'show_unlimited_sessions',
        'disable_messages_and_follow_ups', 'is_one_time', 'is_free_trial',
    ];

    /**
     * Long-form text sections shown to customers in the app.
     *
     * @var list<string>
     */
    public const array TEXT_SECTIONS = [
        'faqs' => 'FAQs',
        'guidelines' => 'Guidelines',
        'dos_and_donts' => "Dos and Don'ts",
        'shopping_list' => 'Shopping List',
        'snack_list' => 'Snack List',
        'activities' => 'Activities',
        'other_text' => 'Other Text',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /**
     * Normalise flags and free text before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            ...collect(self::FLAGS)->mapWithKeys(fn (string $flag): array => [$flag => $this->boolean($flag)])->all(),
            'name' => $this->filled('name') ? $this->string('name')->squish()->toString() : null,
            'app_sequence' => $this->input('app_sequence') ?: 0,
            'session_count' => $this->input('session_count') ?: 0,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:10000'];

        return [
            'name' => ['required', 'string', 'max:200'],
            'description' => $text,
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['string', 'distinct', Rule::in(array_keys(MembershipPlanOptions::categories()))],
            'show_in_app' => ['boolean'],
            'restrict_buy_in_app' => ['boolean'],
            'allow_class_booking_in_app' => ['exclude_if:restrict_buy_in_app,true', 'boolean'],
            'trainer_ids' => ['nullable', 'array'],
            'trainer_ids.*' => ['integer', 'distinct', Rule::in(app(BranchContext::class)->trainers()->pluck('id')->all())],
            'session_count' => ['integer', 'min:0', 'max:9999'],
            'show_unlimited_sessions' => ['boolean'],
            'disable_messages_and_follow_ups' => ['boolean'],
            'terms_and_conditions' => ['required', 'string', 'max:10000'],
            'tenure' => ['required', 'integer', 'min:1', 'max:3650'],
            'tenure_unit' => ['required', Rule::in(MembershipPlanOptions::keys('tenure_unit'))],
            'is_one_time' => ['exclude_unless:tenure_unit,day', 'boolean'],
            'freeze_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'is_free_trial' => ['boolean'],
            'price' => ['exclude_if:is_free_trial,true', 'required', 'numeric', 'min:0', 'max:9999999'],
            'discounted_price' => ['exclude_if:is_free_trial,true', 'nullable', 'numeric', 'min:0', 'lte:price'],
            'app_sequence' => ['integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ...array_fill_keys(array_keys(self::TEXT_SECTIONS), $text),
            'appointment_type' => ['nullable', Rule::in(MembershipPlanOptions::keys('appointment_type'))],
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
            'name.required' => 'Please add membership plan name.',
            'categories.required' => 'Select at least one category.',
            'trainer_ids.*.in' => 'Choose trainers from your team.',
            'tenure.required' => 'Please enter the duration of the plan.',
            'price.required' => 'Please enter the price of the plan.',
            'discounted_price.lte' => 'The discounted price cannot be more than the price.',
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
            'name' => 'membership plan name',
            'categories.*' => 'category',
            'trainer_ids.*' => 'trainer',
            'tenure' => 'membership plan tenure',
            'tenure_unit' => 'tenure unit',
            'freeze_days' => 'freeze days',
            'app_sequence' => 'sequencing in app',
            'image' => 'membership plan image',
            ...array_map('strtolower', self::TEXT_SECTIONS),
        ];
    }

    /**
     * Whether the plan includes personal training, which is what trainers and sessions apply to.
     */
    public function isPersonalTraining(): bool
    {
        return in_array(MembershipPlanOptions::PersonalTrainingCategory, $this->validated('categories'), true);
    }

    /**
     * The validated plan as MembershipPlan attributes, dropping settings that do not apply.
     *
     * @return array<string, mixed>
     */
    public function planAttributes(): array
    {
        $attributes = $this->safe()->except(['trainer_ids', 'image']);
        $attributes['categories'] = array_values($attributes['categories']);
        $attributes['allow_class_booking_in_app'] ??= false;
        $attributes['is_one_time'] ??= false;

        if (! $this->isPersonalTraining()) {
            $attributes['session_count'] = 0;
            $attributes['show_unlimited_sessions'] = false;
        }

        if ($attributes['is_free_trial']) {
            $attributes['price'] = 0;
            $attributes['discounted_price'] = null;
        }

        return $attributes;
    }

    /**
     * The trainers to assign: only personal training plans have them.
     *
     * @return list<int>
     */
    public function trainerIds(): array
    {
        return $this->isPersonalTraining() ? array_map('intval', $this->validated('trainer_ids') ?? []) : [];
    }
}
