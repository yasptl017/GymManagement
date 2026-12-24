<?php

namespace App\Models;

use Database\Factories\ClassBookingFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's place in one day's class of a batch. A booking past the batch capacity
 * waits as "pending" until it is approved.
 */
class ClassBooking extends Model
{
    /** @use HasFactory<ClassBookingFactory> */
    use HasFactory;

    /**
     * Statuses that hold a place in the class.
     *
     * @var list<string>
     */
    public const array PLACE_STATUSES = ['booked', 'approved'];

    /**
     * Every field is set explicitly by the controllers.
     *
     * @var list<string>
     */
    protected $fillable = [];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'class_date' => 'date',
            'checked_in_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'deleted_at' => 'datetime',
            'feedback_at' => 'datetime',
            'rating' => 'integer',
        ];
    }

    /**
     * Bookings that were not deleted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function kept(Builder $query): void
    {
        $query->whereNull('deleted_at');
    }

    /**
     * Bookings that hold a place: booked or approved, not cancelled or deleted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingPlace(Builder $query): void
    {
        $query->whereNull('deleted_at')->whereIn('status', self::PLACE_STATUSES);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<Enquiry, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class, 'enquiry_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function booker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }
}
