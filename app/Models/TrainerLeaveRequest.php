<?php

namespace App\Models;

use Database\Factories\TrainerLeaveRequestFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainerLeaveRequest extends Model
{
    /** @use HasFactory<TrainerLeaveRequestFactory> */
    use HasFactory;

    public const MODES = [
        'full' => 'Full day',
        'morning_half' => 'Morning half day',
        'evening_half' => 'Evening half day',
    ];

    public const TYPES = ['paid' => 'Paid', 'unpaid' => 'Unpaid'];

    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    /** @var list<string> */
    protected $fillable = ['start_date', 'end_date', 'mode', 'reason'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return Attribute<float, never> */
    protected function leaveDays(): Attribute
    {
        return Attribute::get(fn (): float => ($this->start_date->diffInDays($this->end_date) + 1)
            * ($this->mode === 'full' ? 1 : 0.5));
    }

    public function canReview(): bool
    {
        return $this->status === 'pending' && $this->cancelled_at === null;
    }

    /** @return BelongsTo<Gym, $this> */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<User, $this> */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
