<?php

namespace App\Http\Requests\Gym;

use App\Support\BranchContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCenterAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(BranchContext::class)->gym() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $holiday = $this->route('kind') === 'holidays';

        return [
            'branch_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->branches()->pluck('id')->all())],
            'title' => ['required', 'string', 'max:200'],
            'description' => [$holiday ? 'nullable' : 'required', 'string', 'max:5000'],
            'audience' => ['required', Rule::in($this->route('kind') === 'notices' ? ['customer', 'trainer'] : ['customer'])],
            'is_active' => ['required', 'boolean'],
            'event_at' => [$holiday ? 'required' : 'exclude', 'date_format:Y-m-d\\TH:i'],
            'event_type' => [$holiday ? 'required' : 'exclude', Rule::in(['public', 'government', 'gym'])],
            'is_holiday' => [$holiday ? 'required' : 'exclude', 'boolean'],
            'send_wish' => [$holiday ? 'required' : 'exclude', 'boolean'],
        ];
    }
}
