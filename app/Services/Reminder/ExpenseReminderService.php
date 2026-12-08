<?php

namespace App\Services\Reminder;

use App\Events\ExpenseReminderEvent;
use App\Models\User;
use App\Services\Notifications\NotificationServiceInterface;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\NotificationType;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ExpenseReminderService extends BaseService implements ExpenseReminderServiceInterface
{
    public function __construct(private readonly NotificationServiceInterface $notificationService)
    {
    }

    public function notifyInactiveUsers(int $days = 3): ServiceResponse
    {
        return $this->execute(function () use ($days) {
            $logger = Log::channel('commandlog');
            $threshold = Carbon::now()->subDays($days);

            $users = User::whereDoesntHave('expenses', function ($query) use ($threshold) {
                $query->where('created_at', '>=', $threshold);
            })->get();

            foreach ($users as $user) {
                $message = "Hello {$user->username}, just a polite reminder. Remember to log your expenses!";

                // Send and save the notification
                $this->notificationService->notifyUser($user->id, $message, NotificationType::REMINDER);

                // Send realtime event
                event(new ExpenseReminderEvent($user->id, $message, NotificationType::REMINDER));

                $logger->info("Notification sent to: {$user->email}");
            }

            return $this->success(null, 'Expense check completed!', ['notified' => $users->count()]);
        }, 'Unable to send expense reminders.');
    }
}
