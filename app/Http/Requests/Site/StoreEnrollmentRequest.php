<?php

namespace App\Http\Requests\Site;

use App\Models\Enquiry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * The public enrollment form: the enquiry details with an address, how the visitor heard of the gym,
 * an optional referral code, the fitness center's terms and the visitor's signature.
 */
class StoreEnrollmentRequest extends StorePublicEnquiryRequest
{
    /** The largest signature image accepted, in bytes. */
    public const int MAX_SIGNATURE_BYTES = 512 * 1024;

    private ?string $signatureImage = null;

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $code = trim((string) $this->input('referred_member_code'));
        $id = $code === '' ? null : Enquiry::idFromCode($code);

        $this->merge([
            'referred_member_code' => $code === '' ? null : ($id === null ? $code : Enquiry::codeFor($id)),
            'remarks' => $this->filled('remarks') ? trim((string) $this->input('remarks')) : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        return [
            ...$rules,
            'date_of_birth' => ['required', ...array_slice($rules['date_of_birth'], 1)],
            'address_line_1' => ['required', 'string', 'max:200'],
            'address_line_2' => ['required', 'string', 'max:200'],
            'source_promotion' => ['required', ...array_slice($rules['source_promotion'], 1)],
            'client_rep_id' => ['nullable', ...array_slice($rules['client_rep_id'], 1)],
            'referred_member_code' => ['nullable', 'string', 'max:32'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'signature' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:'.(int) ceil(self::MAX_SIGNATURE_BYTES * 4 / 3 + 32)],
            'terms' => ['accepted'],
        ];
    }

    /**
     * Check the referral code and the signature image.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('referred_member_code') && ! $validator->errors()->has('referred_member_code')) {
                    $id = Enquiry::idFromCode((string) $this->input('referred_member_code'));
                    $branch = $this->site()->branch;
                    $exists = $id !== null && Enquiry::query()->whereKey($id)->whereIn('branch_id', $branch->gym->branches()->select('id'))->active()->exists();

                    if (! $exists) {
                        $validator->errors()->add('referred_member_code', 'This referral code was not found. Leave it empty if you do not have one.');
                    }
                }

                if (! $validator->errors()->has('signature') && $this->signatureImage() === null) {
                    $validator->errors()->add('signature', 'Please provide a signature before submitting.');
                }
            },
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
            ...parent::messages(),
            'signature.required' => 'Please provide a signature before submitting.',
            'signature.starts_with' => 'Please provide a signature before submitting.',
            'signature.max' => 'The signature is too large. Clear it and sign again.',
            'terms.accepted' => 'Please accept the terms & conditions.',
            'source_promotion.required' => 'Tell us how you got to know about us.',
        ];
    }

    /**
     * The validated details as enquiry attributes.
     *
     * @return array<string, mixed>
     */
    public function enquiryAttributes(): array
    {
        $attributes = parent::enquiryAttributes();

        if (! empty($attributes['referred_member_code'])) {
            $attributes['source_enquiry'] = 'member_referral';
        }

        return $attributes;
    }

    /**
     * The signature as PNG bytes, or null when it is not a valid PNG image.
     */
    public function signatureImage(): ?string
    {
        if ($this->signatureImage !== null) {
            return $this->signatureImage;
        }

        $data = substr((string) $this->input('signature'), strlen('data:image/png;base64,'));
        $bytes = base64_decode($data, true);

        if ($bytes === false || $bytes === '' || strlen($bytes) > self::MAX_SIGNATURE_BYTES || ! str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return null;
        }

        $size = @getimagesizefromstring($bytes);

        if ($size === false || $size[2] !== IMAGETYPE_PNG || $size[0] > 3000 || $size[1] > 3000) {
            return null;
        }

        return $this->signatureImage = $bytes;
    }
}
