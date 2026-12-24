<?php
namespace App\Http\Requests\Gym;
use App\Support\AppSettingOptions;
use App\Support\BranchContext;
use App\Support\MembershipPlanOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class SaveAppContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $kind = $this->route('kind');
        abort_unless(isset(AppSettingOptions::KINDS[$kind]), 404);
        $rules = [
            'branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'name' => [$kind === 'gallery' ? 'nullable' : 'required', 'string', 'max:255'],
            'image' => [Rule::requiredIf(in_array($kind, ['gallery', 'banners'], true) && ! $this->route('content')?->image_path), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'is_active' => ['sometimes', 'boolean'],
            'ordering' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
        if ($kind === 'gallery') {
            $rules += ['image_types' => ['required', 'array', 'min:1', 'max:2'], 'image_types.*' => [Rule::in(['gallery', 'offer'])], 'login_type' => ['nullable', Rule::in(['NUMBER_LOGIN', 'SLIDER_LOGIN'])]];
        } elseif ($kind === 'services') {
            $rules += ['category' => ['required', Rule::in(array_keys(MembershipPlanOptions::categories()))], 'destination' => ['nullable', Rule::in(['CLASS_LISTING', 'MEMBERSHIP'])], 'custom_name' => ['nullable', 'string', 'max:255']];
        } else {
            $rules += [
                'link' => [$kind === 'banners' ? 'nullable' : 'required', Rule::in(array_keys(AppSettingOptions::LINKS))],
                'audience' => ['required', Rule::in(array_keys(AppSettingOptions::AUDIENCES))],
                'link_id' => ['nullable', 'string', 'max:2048', Rule::when(in_array($this->input('link'), ['WEB', 'EXTERNAL_WEB', 'VIDEO'], true), ['required', 'url:http,https'])],
                'action_id' => ['nullable', 'string', 'max:150'],
            ];
            if ($kind === 'banners') {
                $rules += ['website_url' => ['nullable', 'url:http,https', 'max:2048'], 'is_external_link' => ['sometimes', 'boolean'], 'categories' => ['nullable', 'array', 'max:13'], 'categories.*' => [Rule::in(array_keys(AppSettingOptions::CATEGORIES))]];
            } else {
                $rules += ['icon' => ['required', Rule::in(array_keys($kind === 'quick-actions' ? AppSettingOptions::QUICK_ICONS : AppSettingOptions::ICONS))], 'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/']];
            }
        }
        return $rules;
    }
}
