<?php

namespace App\Services\Reminder;

use App\Support\ServiceResponse;

interface ExpenseReminderServiceInterface
{
    /** Reminds users who have not added an expense in $days days. meta: notified. */
    public function notifyInactiveUsers(int $days = 3): ServiceResponse;
}
