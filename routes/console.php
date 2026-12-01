<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shared hosting (cPanel/Bluehost) has no Supervisor/systemd to keep a
// `queue:work` daemon alive, so a single cPanel cron entry runs
// `schedule:run` every minute instead, and this drains the queue
// (order-status push jobs, etc.) on that same cadence.
Schedule::command('queue:work --stop-when-empty --tries=3 --timeout=60')
    ->everyMinute()
    ->withoutOverlapping();
