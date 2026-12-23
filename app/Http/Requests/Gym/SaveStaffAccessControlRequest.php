<?php

namespace App\Http\Requests\Gym;

use App\Enums\UserRole;
use App\Support\StaffOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStaffAccessControlRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::GymOwner) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $roles = implode(',', array_keys(StaffOptions::ROLES));

        return [
            'permissions' => ['nullable', 'array:'.$roles],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', 'distinct', Rule::in(StaffOptions::permissionKeys())],
            'menu_access' => ['nullable', 'array:'.$roles],
            'menu_access.*' => ['array'],
            'menu_access.*.*' => ['string', 'distinct', Rule::in(StaffOptions::MENUS)],
        ];
    }
}
