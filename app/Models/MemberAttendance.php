<?php

namespace App\Models;

use Database\Factories\MemberAttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberAttendance extends Model
{
    /** @use HasFactory<MemberAttendanceFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['checked_in_at', 'checked_out_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime', 'checked_out_at' => 'datetime'];
    }

    /** @return BelongsTo<Enquiry, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
