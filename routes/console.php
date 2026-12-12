<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('events:sync-status')->daily();
Schedule::command('payments:expire')->daily();
Schedule::command('news:send-volunteer-reminders')->hourly()->withoutOverlapping(60);
