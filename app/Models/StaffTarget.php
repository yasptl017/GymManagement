<?php

namespace App\Models;

use Database\Factories\StaffTargetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffTarget extends Model
{
    /** @use HasFactory<StaffTargetFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['year', 'month', 'target_type', 'commission_type', 'levels'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['year' => 'integer', 'month' => 'integer', 'levels' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

}
