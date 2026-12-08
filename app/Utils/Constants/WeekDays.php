<?php

namespace App\Utils\Constants;

class WeekDays
{
    /** Short day keys used by the recurring expense form => full day names stored in schedule_config. */
    public const SHORT_TO_FULL = [
        'sun' => 'Sunday',
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thur' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
    ];
}
