<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Whether Laravel's scheduler (the `schedule:run` cron job) is running on the hosting. It sends the automatic
 * messages, works through the queue of SMS, WhatsApp and email and syncs the biometric devices, so without it
 * nothing queued ever goes out.
 */
class Scheduler
{
    public const string HEARTBEAT_KEY = 'scheduler:last-run';

    /** After this long without a run the scheduler counts as stopped. */
    public const int STALE_MINUTES = 5;

    /**
     * The command to add as an every-minute cron job.
     */
    public static function cronCommand(string $php = '/usr/bin/php'): string
    {
        return 'cd '.base_path().' && '.$php.' artisan schedule:run >> /dev/null 2>&1';
    }

    public static function beat(): void
    {
        Cache::put(self::HEARTBEAT_KEY, now()->toIso8601String(), now()->addDay());
    }

    public static function lastRun(): ?Carbon
    {
        $lastRun = Cache::get(self::HEARTBEAT_KEY);

        return is_string($lastRun) ? Carbon::parse($lastRun) : null;
    }

    public static function running(): bool
    {
        return self::lastRun()?->gt(now()->subMinutes(self::STALE_MINUTES)) ?? false;
    }

    /**
     * Whether QUEUE_CONNECTION names a queue connection that exists, e.g. not "file".
     */
    public static function queueConfigured(): bool
    {
        return is_array(config('queue.connections.'.config('queue.default')));
    }
}
