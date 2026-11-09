<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Equivalent to running backfill_zoom.py on a cron — keeps the local meetings
// table in sync with anything created/edited straight in the Zoom dashboard.
Schedule::command('zoom:backfill')->dailyAt('03:00')->onOneServer()->withoutOverlapping();
