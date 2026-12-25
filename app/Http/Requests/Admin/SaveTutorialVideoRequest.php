<?php

namespace App\Http\Requests\Admin;

use App\Support\HelpOptions;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A tutorial video added or edited by the super admin.
 */
class SaveTutorialVideoRequest extends FormRequest
{
    /**
     * Super admins only; the route middleware checks the role.
     */
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $tags = collect(explode(',', (string) $this->input('tags')))->map(fn (string $tag): string => trim($tag))->filter()->unique()->values();

        $this->merge(['tags' => $tags->all(), 'is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'video_url' => ['required', 'url:https', 'max:500', self::playableVideo()],
            'category' => ['required', Rule::in(array_keys(HelpOptions::CATEGORIES))],
            'tags' => ['array', 'max:6'],
            'tags.*' => ['string', 'max:30'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Only YouTube, Google Drive and Vimeo links, which the help pages can play.
     */
    public static function playableVideo(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || HelpOptions::embedUrl($value) === null) {
                $fail('Use a YouTube, Google Drive or Vimeo video link.');
            }
        };
    }
}
