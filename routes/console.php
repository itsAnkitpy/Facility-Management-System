<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// DEMO MODE (staging): run more frequently for client demo.
// TODO AFTER MEETING: revert to ->everyFifteenMinutes() for production.
Schedule::command('bookings:send-instruction-reminders')
    // ->everyFifteenMinutes()
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();
// Check SLA breaches every 15 minutes
Schedule::command('issues:check-sla')->everyFifteenMinutes();
