<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('assignments:activate-due')->everyMinute();
Schedule::command('notifications:send-due')->everyFiveMinutes();
Schedule::command('reservations:cancel-expired')->daily();
Schedule::command('submissions:process-overdue')->everyFifteenMinutes();
