<?php

namespace App\Support;

/**
 * Choice lists of the Batches & Classes section. Keys are stored; labels are displayed.
 */
class ClassOptions
{
    /**
     * Week days, keyed by Carbon's English day name.
     *
     * @var array<string, string>
     */
    public const array DAYS = [
        'Monday' => 'Mon', 'Tuesday' => 'Tue', 'Wednesday' => 'Wed', 'Thursday' => 'Thu',
        'Friday' => 'Fri', 'Saturday' => 'Sat', 'Sunday' => 'Sun',
    ];

    /**
     * Who a batch or program is for.
     *
     * @var array<string, string>
     */
    public const array GENDERS = ['unisex' => 'Unisex', 'men' => 'Men', 'women' => 'Women'];

    /**
     * Which clients may join a program.
     *
     * @var array<string, string>
     */
    public const array PROGRAM_TYPES = [
        'all' => 'All Clients',
        'paid' => 'Only Paid Clients',
        'free_trial' => 'Only Free Trial Clients',
        'paid_trial' => 'Only Paid & Trial Clients',
        'enquiries' => 'Only Prospects/Enquiries',
        'enquiries_trial' => 'Only Prospects/Enquiries & Trial Clients',
        'expired_trial' => 'Only Expired & Trial Clients',
        'expired' => 'Only Expired',
    ];

    /**
     * Booking statuses of the class waiting list.
     *
     * @var array<string, string>
     */
    public const array REQUEST_STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    /**
     * How a member was checked in to a class.
     *
     * @var array<string, string>
     */
    public const array CHECK_IN_SOURCES = ['live' => 'By Live Session', 'scan' => 'By Scan QR'];

    /**
     * The source recorded when the gym panel cancels or deletes a booking.
     */
    public const string PANEL_SOURCE = 'Gym panel';

    /**
     * Days, shortened and joined, e.g. "Mon, Wed, Fri".
     *
     * @param  list<string>|null  $days
     */
    public static function daysLabel(?array $days): string
    {
        $days ??= [];

        if (count($days) === count(self::DAYS)) {
            return 'All days';
        }

        return collect(self::DAYS)->only($days)->implode(', ') ?: '—';
    }
}
