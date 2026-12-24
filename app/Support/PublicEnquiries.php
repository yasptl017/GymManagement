<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Enquiry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Save what a visitor sends from a public enquiry or enrollment form.
 *
 * A visitor whose mobile number is already on file is not added twice: their record gets a new
 * follow-up instead, and the form answers the same way so it never tells who is registered.
 */
class PublicEnquiries
{
    public const string SIGNATURE_DISK = 'local';

    /**
     * @param  array<string, mixed>  $attributes  Enquiry attributes from the form.
     * @param  string|null  $signature  PNG bytes of the visitor's signature.
     */
    public static function save(Branch $branch, array $attributes, string $formName, ?string $signature = null): Enquiry
    {
        $ownerId = $branch->gym->owner_id;
        $signaturePath = $signature === null ? null : 'signatures/'.$branch->id.'/'.Str::uuid().'.png';

        if ($signaturePath !== null) {
            Storage::disk(self::SIGNATURE_DISK)->put($signaturePath, $signature);
        }

        try {
            return DB::transaction(function () use ($branch, $attributes, $formName, $ownerId, $signaturePath): Enquiry {
                $existing = Enquiry::query()
                    ->whereIn('branch_id', $branch->gym->branches()->select('id'))
                    ->active()
                    ->where(fn ($query) => $query->where('mobile', $attributes['mobile'])->orWhere('alternate_mobile', $attributes['mobile']))
                    ->lockForUpdate()
                    ->first();

                $member = $existing ?? self::newEnquiry($branch, $attributes, $ownerId);

                if ($signaturePath !== null && $member->signature_path === null) {
                    $member->forceFill(['signature_path' => $signaturePath, 'signed_at' => now()])->save();
                }

                $followUp = $member->followUps()->make([
                    'type' => 'enquiry',
                    'assigned_to_id' => $attributes['client_rep_id'] ?? $member->client_rep_id ?? $ownerId,
                    'response' => 'follow_up_again',
                    'convertibility' => 'unpitched',
                    'contact_type' => 'in_person',
                    'next_followup_date' => today(),
                    'comment' => $existing === null
                        ? "Submitted the {$formName} at {$branch->name}."
                        : "Submitted the {$formName} at {$branch->name} again.".self::note($attributes),
                ]);
                $followUp->created_by = $ownerId;
                $followUp->save();

                return $member;
            });
        } catch (Throwable $exception) {
            if ($signaturePath !== null) {
                Storage::disk(self::SIGNATURE_DISK)->delete($signaturePath);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private static function newEnquiry(Branch $branch, array $attributes, ?int $ownerId): Enquiry
    {
        $member = new Enquiry([
            'source_enquiry' => 'unknown',
            'followup_stage' => 'untapped',
            ...$attributes,
            'mobile_withheld' => false,
            'enquiry_date' => today(),
        ]);
        $member->branch_id = $branch->id;
        $member->created_by = $ownerId;
        $member->status = 'open';
        $member->save();

        return $member;
    }

    /**
     * What the visitor wrote, kept on the follow-up of a returning visitor.
     *
     * @param  array<string, mixed>  $attributes
     */
    private static function note(array $attributes): string
    {
        return empty($attributes['remarks']) ? '' : ' Message: '.Str::limit((string) $attributes['remarks'], 500);
    }
}
