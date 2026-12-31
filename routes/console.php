<?php

use App\Support\Scheduler;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:send-automatic-messages')->hourly()->withoutOverlapping();
Schedule::command('app:sync-biometric-access')->dailyAt('00:15')->withoutOverlapping();

// Shared hosting has no long-running queue worker, so the every-minute cron works through the queued SMS,
// WhatsApp and email and stops before the next run starts.
Schedule::call(fn () => Scheduler::beat())->everyMinute()->name('scheduler-heartbeat');
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=1')->everyMinute()->withoutOverlapping(2);
