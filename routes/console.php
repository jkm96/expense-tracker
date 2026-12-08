<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('app:notify-missing-expenses')
    ->daily()
    ->runInBackground()
    ->withoutOverlapping();

// Expenses are picked up within RECURRING_PROCESS_GRACE_MINUTES of their due time,
// so this must run more often than that window; repeat runs skip what is already generated
Schedule::command('app:process-recurring-expenses')
    ->everyMinute()
    ->runInBackground()
    ->withoutOverlapping();
