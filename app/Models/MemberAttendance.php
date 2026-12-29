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

    /**
     * How a check-in was recorded: by staff at the desk, by the member on the self check-in page, or by a biometric device.
     *
     * @var array<string, string>
     */
    public const array SOURCES = ['manual' => 'Manual', 'self' => 'Self Check-in', 'biometric' => 'Biometric Device'];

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

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * How the check-in was recorded, with who recorded it at the desk.
     */
    public function sourceLabel(): string
    {
        $label = self::SOURCES[$this->source] ?? ($this->recorded_by !== null ? 'Manual' : '—');

        return $this->recorder !== null ? $label.' · '.$this->recorder->name : $label;
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
