<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\ClassBooking;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Books members into a day's class of a batch. A class that is full puts the booking on the
 * waiting list ("pending") until a place is approved.
 */
class ClassBookings
{
    /**
     * Book a member into the batch's class on a date.
     *
     * @throws ValidationException when the class does not run that day, the member may not join, or is already booked.
     */
    public function book(Batch $batch, Enquiry $member, Carbon $date, User $bookedBy): ClassBooking
    {
        if ($batch->deactivated_at !== null || ! $batch->runsOn($date)) {
            throw ValidationException::withMessages(['class_date' => "{$batch->name} does not run on {$date->format('l, M j')}."]);
        }

        if (! $batch->admits($member->gender)) {
            throw ValidationException::withMessages(['member_code' => "{$batch->name} is for ".strtolower(ClassOptions::GENDERS[$batch->gender]).' only.']);
        }

        return DB::transaction(function () use ($batch, $member, $date, $bookedBy): ClassBooking {
            Batch::query()->whereKey($batch->id)->lockForUpdate()->first();

            $existing = ClassBooking::query()->kept()
                ->where('batch_id', $batch->id)
                ->where('enquiry_id', $member->id)
                ->whereDate('class_date', $date)
                ->whereIn('status', ['booked', 'approved', 'pending'])
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages(['member_code' => "{$member->customer_name} is already booked into this class."]);
            }

            $booking = new ClassBooking;
            $booking->forceFill([
                'branch_id' => $batch->branch_id,
                'batch_id' => $batch->id,
                'enquiry_id' => $member->id,
                'booked_by' => $bookedBy->id,
                'class_date' => $date->toDateString(),
                'status' => $this->hasPlace($batch, $date) ? 'booked' : 'pending',
                'token' => Str::upper(Str::random(8)),
                'plan_name' => $member->latestSubscription()->first()?->plan_name,
            ])->save();

            return $booking;
        });
    }

    /**
     * Approve a waiting booking when a place is free. Returns false, leaving it waiting, when the class is still full.
     */
    public function approve(ClassBooking $booking): bool
    {
        return DB::transaction(function () use ($booking): bool {
            $batch = Batch::query()->whereKey($booking->batch_id)->lockForUpdate()->firstOrFail();

            if (! $this->hasPlace($batch, $booking->class_date)) {
                return false;
            }

            return $booking->forceFill(['status' => 'approved'])->save();
        });
    }

    /**
     * Places taken in the batch's class on a date.
     */
    public function bookedCount(Batch $batch, Carbon $date): int
    {
        return ClassBooking::query()->holdingPlace()->where('batch_id', $batch->id)->whereDate('class_date', $date)->count();
    }

    private function hasPlace(Batch $batch, Carbon $date): bool
    {
        return $batch->capacity === null || $this->bookedCount($batch, $date) < $batch->capacity;
    }
}
