<?php

namespace App\Models;

use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['name', 'city', 'address', 'phone', 'is_active', 'profile'])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    /**
     * Give each new branch the code used in its public links and QR codes.
     */
    protected static function booted(): void
    {
        static::creating(function (Branch $branch): void {
            $branch->public_code ??= self::newPublicCode();
        });
    }

    /**
     * An unguessable code for a branch's public links.
     */
    public static function newPublicCode(): string
    {
        return Str::lower(Str::random(16));
    }

    /**
     * The branch's public code, created for branches saved before codes existed.
     */
    public function publicCode(): string
    {
        if ($this->public_code === null) {
            $this->forceFill(['public_code' => self::newPublicCode()])->save();
        }

        return $this->public_code;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'profile' => 'array',
        ];
    }

    /**
     * The gym this branch belongs to.
     *
     * @return BelongsTo<Gym, $this>
     */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }
}
