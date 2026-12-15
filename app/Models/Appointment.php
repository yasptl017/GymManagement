<?php

namespace App\Models;

use App\Support\AppointmentOptions;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    /**
     * Branch, linked enquiry and creator are set by the controller.
     *
     * @var list<string>
     */
    protected $fillable = [
        'status', 'purpose', 'comments', 'appointment_date', 'start_time', 'end_time', 'customer_code',
        'handled_by_id', 'room_no', 'notify_client',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'notify_client' => 'boolean',
        ];
    }

    /**
     * The time slot, e.g. "10:00 AM – 10:30 AM".
     *
     * @return Attribute<string, never>
     */
    protected function timeRange(): Attribute
    {
        return Attribute::get(fn (): string => self::formatTime($this->start_time).' – '.self::formatTime($this->end_time));
    }

    /**
     * The purpose as shown to staff.
     *
     * @return Attribute<string|null, never>
     */
    protected function purposeLabel(): Attribute
    {
        return Attribute::get(fn (): ?string => AppointmentOptions::label('purpose', $this->purpose));
    }

    /**
     * The customer's name when the code belongs to an enquiry, otherwise the code.
     *
     * @return Attribute<string, never>
     */
    protected function customerLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->enquiry?->customer_name ?? $this->customer_code);
    }

    /**
     * A stored time ("14:30:00") as "02:30 PM".
     */
    public static function formatTime(?string $time): string
    {
        return $time === null ? '' : Carbon::createFromFormat('H:i', substr($time, 0, 5))->format('h:i A');
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Enquiry, $this>
     */
    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(Enquiry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
