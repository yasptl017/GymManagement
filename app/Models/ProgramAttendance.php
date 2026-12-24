<?php

namespace App\Models;

use Database\Factories\ProgramAttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramAttendance extends Model
{
    /** @use HasFactory<ProgramAttendanceFactory> */
    use HasFactory;

    /**
     * Program, member and recorder are set by the controller.
     *
     * @var list<string>
     */
    protected $fillable = ['attended_at'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['attended_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<Enquiry, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }
}
