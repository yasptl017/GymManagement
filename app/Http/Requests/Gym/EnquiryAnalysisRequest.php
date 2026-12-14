<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class EnquiryAnalysisRequest extends FormRequest
{
    /**
     * The two sides of the "This v/s That" comparison.
     *
     * @var list<string>
     */
    public const array SIDES = ['this', 'that'];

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
        $clientReps = ['none', ...app(BranchContext::class)->employees()->pluck('id')->map(fn (int $id): string => (string) $id)];

        $rules = ['year' => ['nullable', 'integer', 'min:2000', 'max:'.today()->year]];

        foreach (self::SIDES as $side) {
            $rules["{$side}_from"] = ['nullable', 'date'];
            $rules["{$side}_to"] = ['nullable', 'date', "after_or_equal:{$side}_from"];
            $rules["{$side}_rep"] = ['nullable', Rule::in($clientReps)];
        }

        return $rules;
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'this_from' => 'This from date', 'this_to' => 'This to date', 'this_rep' => 'This client rep',
            'that_from' => 'That from date', 'that_to' => 'That to date', 'that_rep' => 'That client rep',
        ];
    }

    public function year(): int
    {
        return (int) $this->validated('year', today()->year);
    }

    /**
     * The chosen range and client rep of one side. "This" defaults to this month, "that" to last month.
     *
     * @return array{from: Carbon, to: Carbon, rep: ?string}
     */
    public function side(string $side): array
    {
        $defaults = $side === 'this'
            ? [today()->startOfMonth(), today()]
            : [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()->startOfDay()];

        return [
            'from' => $this->validated("{$side}_from") ? Carbon::parse($this->validated("{$side}_from")) : $defaults[0],
            'to' => $this->validated("{$side}_to") ? Carbon::parse($this->validated("{$side}_to")) : $defaults[1],
            'rep' => $this->validated("{$side}_rep"),
        ];
    }
}
