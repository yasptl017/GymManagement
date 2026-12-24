<?php

namespace App\Models;

use Database\Factories\StaffAttendanceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    /** @use HasFactory<StaffAttendanceFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['checked_in_at', 'checked_out_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime', 'checked_out_at' => 'datetime'];
    }

    /**
     * Visits that have not been checked out yet.
     *
     * @param  Builder<StaffAttendance>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('checked_out_at');
    }

    /**
     * Visits started today that have not been checked out: the staff member is in the gym.
     *
     * @param  Builder<StaffAttendance>  $query
     */
    public function scopeInGym(Builder $query): void
    {
        $query->whereNull('checked_out_at')->where('checked_in_at', '>=', today());
    }

    /**
     * Visits from before today that were never checked out.
     *
     * @param  Builder<StaffAttendance>  $query
     */
    public function scopeMissedCheckOut(Builder $query): void
    {
        $query->whereNull('checked_out_at')->where('checked_in_at', '<', today());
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
