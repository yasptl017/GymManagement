<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:send-automatic-messages')->hourly()->withoutOverlapping();
Schedule::command('app:sync-biometric-access')->dailyAt('00:15')->withoutOverlapping();
