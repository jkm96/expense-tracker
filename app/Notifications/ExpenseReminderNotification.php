<?php

namespace App\Notifications;

use App\Utils\Enums\NotificationType;
use App\Utils\Helpers\DateHelper;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class ExpenseReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $message;
    public NotificationType $type;

    /**
     * Create a new notification instance.
     */
    public function __construct($message, NotificationType $type = NotificationType::REMINDER)
    {
        $this->message = $message;
        $this->type = $type;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database',WebPushChannel::class];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'type' => $this->type->value,
            'timestamp' => Carbon::now()->setTimezone(config('app.timezone')),
        ];
    }

    public function toWebPush($notifiable, $notification)
    {
        return (new WebPushMessage)
            ->title('Expense Reminder')
            ->icon('/icon.png') // Path to your notification icon
            ->body('Hello, do not forget to log your expenses!')
            ->action('Manage Expenses', route('expense.manage'));
    }
}
