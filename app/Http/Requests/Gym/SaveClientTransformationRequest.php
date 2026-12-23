<?php

namespace App\Http\Requests\Gym;

use App\Enums\UserRole;
use App\Models\ClientTransformation;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveClientTransformationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $context = app(BranchContext::class);
        $transformation = $this->route('transformation');

        if ($transformation instanceof ClientTransformation) {
            abort_unless($transformation->gym_id === $context->gymOrFail()->id
                && $context->inScope()->contains('id', $transformation->branch_id), 404);
        }

        return $context->gym() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $context = app(BranchContext::class);
        $trainers = User::query()->where('gym_id', $context->gymOrFail()->id)
            ->where('role', UserRole::Trainer)
            ->whereHas('trainerProfile', fn ($query) => $query->where('branch_id', $this->integer('branch_id')))
            ->pluck('id');

        return [
            'branch_id' => ['required', 'integer', Rule::in($context->inScope()->pluck('id'))],
            'trainer_id' => ['required', 'integer', Rule::in($trainers)],
            'client_name' => ['required', 'string', 'max:150'],
            'period' => ['required', 'integer', 'min:1', 'max:9999'],
            'unit' => ['required', Rule::in(ClientTransformation::UNITS)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:500'],
            'image' => [$this->route('transformation') ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['trainer_id.in' => 'Select a trainer from the selected branch.'];
    }
}
