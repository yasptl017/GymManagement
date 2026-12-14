<?php

namespace App\Http\Requests\Gym\Concerns;

use App\Support\BranchContext;
use App\Support\EnquiryOptions;
use Illuminate\Validation\Rule;

/**
 * Validation for the follow-up fields, shared by the add-enquiry form and the add-follow-up dialog.
 */
trait ValidatesFollowUp
{
    /**
     * Fields that belong to a follow-up rather than the enquiry itself.
     *
     * @var list<string>
     */
    protected static array $followUpFields = [
        'followup_type', 'followup_assigned_to_id', 'followup_response', 'followup_convertibility',
        'expected_date', 'expected_amount', 'next_followup_date', 'followup_contact_type', 'followup_comment',
    ];

    /**
     * Default an empty next follow-up date to today, as the form promises.
     */
    protected function prepareFollowUpForValidation(): void
    {
        $this->merge([
            'next_followup_date' => $this->input('next_followup_date') ?: today()->toDateString(),
        ]);
    }

    /**
     * @param  list<string>  $types  The follow-up types allowed here.
     * @return array<string, array<mixed>>
     */
    protected function followUpRules(array $types): array
    {
        return [
            'followup_type' => ['required', Rule::in($types)],
            'followup_assigned_to_id' => ['required', 'integer', Rule::in(app(BranchContext::class)->employees()->pluck('id')->all())],
            'followup_response' => ['required', Rule::in(EnquiryOptions::keys('response'))],
            'followup_convertibility' => ['required', Rule::in(EnquiryOptions::keys('convertibility'))],
            'expected_date' => ['exclude_unless:followup_convertibility,expected', 'required', 'date', 'after_or_equal:today'],
            'expected_amount' => ['exclude_unless:followup_convertibility,expected', 'required', 'numeric', 'min:0', 'max:9999999'],
            'next_followup_date' => ['required', 'date', 'after_or_equal:today'],
            'followup_contact_type' => ['required', Rule::in(EnquiryOptions::keys('contact_type'))],
            'followup_comment' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function followUpMessages(): array
    {
        return [
            'followup_assigned_to_id.in' => 'Choose someone from your team.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function followUpAttributeNames(): array
    {
        return [
            'followup_type' => 'type of follow up',
            'followup_assigned_to_id' => 'assign to',
            'followup_response' => 'response',
            'followup_convertibility' => 'convertibility',
            'followup_contact_type' => 'contact type',
            'followup_comment' => 'to do / comment',
            'next_followup_date' => 'next follow up date',
        ];
    }

    /**
     * The validated follow-up, keyed by EnquiryFollowUp attribute.
     *
     * @return array<string, mixed>
     */
    public function followUpAttributes(): array
    {
        $validated = $this->validated();

        return [
            'type' => $validated['followup_type'],
            'assigned_to_id' => $validated['followup_assigned_to_id'],
            'response' => $validated['followup_response'],
            'convertibility' => $validated['followup_convertibility'],
            'expected_date' => $validated['expected_date'] ?? null,
            'expected_amount' => $validated['expected_amount'] ?? null,
            'contact_type' => $validated['followup_contact_type'],
            'next_followup_date' => $validated['next_followup_date'],
            'comment' => $validated['followup_comment'],
        ];
    }

    /**
     * The enquiry status implied by this follow-up.
     */
    public function resultingStatus(): string
    {
        return EnquiryOptions::statusFor($this->validated('followup_response'), $this->validated('followup_convertibility'));
    }
}
