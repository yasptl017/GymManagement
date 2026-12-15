<?php

namespace App\Models;

use Database\Factories\TrainerAttendanceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One visit of a trainer to the gym, from check in to check out.
 */
class TrainerAttendance extends Model
{
    /** @use HasFactory<TrainerAttendanceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['branch_id', 'recorded_by', 'checked_in_at', 'checked_out_at'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    /**
     * Visits that have not been checked out yet.
     *
     * @param  Builder<TrainerAttendance>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('checked_out_at');
    }

    /**
     * Visits started today that have not been checked out: the trainer is in the gym.
     *
     * @param  Builder<TrainerAttendance>  $query
     */
    public function scopeInGym(Builder $query): void
    {
        $query->whereNull('checked_out_at')->where('checked_in_at', '>=', today());
    }

    /**
     * Visits from before today that were never checked out.
     *
     * @param  Builder<TrainerAttendance>  $query
     */
    public function scopeMissedCheckOut(Builder $query): void
    {
        $query->whereNull('checked_out_at')->where('checked_in_at', '<', today());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
