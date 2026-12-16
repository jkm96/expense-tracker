<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:notify-missing-expenses')
    ->daily()
    ->runInBackground()
    ->withoutOverlapping();

// Generates every due occurrence, backfilling runs missed while the scheduler was down;
// each occurrence is generated once, so repeat runs are safe
Schedule::command('app:process-recurring-expenses')
    ->everyMinute()
    ->runInBackground()
    ->withoutOverlapping();
