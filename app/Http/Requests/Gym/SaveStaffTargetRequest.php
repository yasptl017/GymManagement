<?php

namespace App\Http\Requests\Gym;

use App\Models\StaffTarget;
use App\Support\BranchContext;
use App\Support\StaffOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveStaffTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app(BranchContext::class);
        $target = $this->route('target');
        if ($target instanceof StaffTarget) {
            abort_unless($context->branches()->contains('id', $target->branch_id), 404);
        }

        return $context->gym() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'user_id' => ['required', 'integer'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'months' => ['required', 'array', 'min:1', $this->route('target') ? 'max:1' : 'max:12'],
            'months.*' => ['required', 'integer', 'distinct', 'between:1,12'],
            'target_type' => ['required', Rule::in(array_keys(StaffOptions::TARGET_TYPES))],
            'commission_type' => ['required', Rule::in(array_keys(StaffOptions::COMMISSION_TYPES))],
            'levels' => ['required', 'array', 'min:1', 'max:5'],
            'levels.*' => ['array:target,commission'],
            'levels.0.target' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'levels.*.target' => ['nullable', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'levels.*.commission' => ['nullable', 'numeric', 'min:0', $this->input('commission_type') === 'PC' ? 'max:100' : 'max:9999999999.99'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if (! StaffOptions::employees(app(BranchContext::class), $this->integer('branch_id'))->contains('id', $this->integer('user_id'))) {
                $validator->errors()->add('user_id', 'Choose an active staff member or trainer assigned to this fitness center.');
            }
            $previous = 0;
            $gap = false;
            foreach ($this->input('levels') as $index => $level) {
                if (blank($level['target'] ?? null)) {
                    $gap = true;
                    if (filled($level['commission'] ?? null)) {
                        $validator->errors()->add("levels.{$index}.target", 'Enter a target for this commission.');
                    }
                    continue;
                }
                if ($gap || (float) $level['target'] <= $previous) {
                    $validator->errors()->add("levels.{$index}.target", 'Targets must increase without skipping a level.');
                }
                $previous = (float) $level['target'];
            }
            $duplicate = StaffTarget::query()->where('branch_id', $this->integer('branch_id'))->where('user_id', $this->integer('user_id'))
                ->where('year', $this->integer('year'))->where('target_type', $this->input('target_type'))->whereIn('month', $this->input('months'))
                ->when($this->route('target'), fn ($query, $target) => $query->whereKeyNot($target->id))->exists();
            if ($duplicate) {
                $validator->errors()->add('months', 'This employee already has this target type for a selected month. Edit the existing target.');
            }
        }];
    }

    /** @return list<array{target: string, commission: string}> */
    public function levels(): array
    {
        return collect($this->validated('levels'))->filter(fn (array $level): bool => filled($level['target'] ?? null))
            ->map(fn (array $level): array => ['target' => number_format((float) $level['target'], 2, '.', ''), 'commission' => number_format((float) ($level['commission'] ?? 0), 2, '.', '')])->values()->all();
    }
}
