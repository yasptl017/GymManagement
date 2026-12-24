<?php

namespace App\Models;

use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A recurring class: the same time slot on the chosen working days.
 */
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    /**
     * Branch and creator are set by the controller, never from request input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name', 'info', 'capacity', 'room_name', 'categories', 'start_date', 'end_date',
        'working_days', 'start_time', 'end_time', 'gender',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'categories' => 'array',
            'working_days' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * The batch id shown to staff, e.g. BT-000012.
     *
     * @return Attribute<string, never>
     */
    protected function code(): Attribute
    {
        return Attribute::get(fn (): string => 'BT-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    /**
     * The time slot, e.g. "06:00 AM - 07:00 AM".
     *
     * @return Attribute<string, never>
     */
    protected function timeLabel(): Attribute
    {
        return Attribute::get(fn (): string => collect([$this->start_time, $this->end_time])
            ->filter()
            ->map(fn (string $time): string => Carbon::parse($time)->format('h:i A'))
            ->implode(' - '));
    }

    /**
     * Whether the batch runs on a date: a working day within its start and end dates.
     */
    public function runsOn(Carbon $date): bool
    {
        return in_array($date->englishDayOfWeek, $this->working_days ?? [], true)
            && ($this->start_date === null || $date->gte($this->start_date))
            && ($this->end_date === null || $date->lte($this->end_date));
    }

    /**
     * Whether a member of this gender may join the batch.
     */
    public function admits(?string $gender): bool
    {
        return match ($this->gender) {
            'men' => $gender === 'male',
            'women' => $gender === 'female',
            default => true,
        };
    }

    /**
     * Batches that have not been deactivated.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    /**
     * Batches that run on a date.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runningOn(Builder $query, Carbon $date): void
    {
        $query->whereJsonContains('working_days', $date->englishDayOfWeek)
            ->where(fn (Builder $query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', $date))
            ->where(fn (Builder $query) => $query->whereNull('end_date')->orWhereDate('end_date', '>=', $date));
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The trainers who conduct the batch.
     *
     * @return BelongsToMany<User, $this>
     */
    public function trainers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'batch_trainer');
    }

    /**
     * Members whose fixed batch this is.
     *
     * @return HasMany<Enquiry, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /**
     * @return HasMany<ClassBooking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }
}
