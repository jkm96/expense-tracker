<?php

namespace App\Services\Notifications;

use App\Models\User;
use App\Notifications\ExpenseReminderNotification;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\NotificationType;
use App\Utils\Helpers\DateHelper;
use Illuminate\Notifications\DatabaseNotification;

class NotificationService extends BaseService implements NotificationServiceInterface
{
    public function retrieveAll(int $userId, int $perPage): ServiceResponse
    {
        return $this->execute(function () use ($userId, $perPage) {
            return DatabaseNotification::where('notifiable_id', $userId)
                ->latest()
                ->paginate($perPage)
                ->through(function ($notification) {
                    $notification->type = NotificationType::tryFrom($notification->data['type'] ?? '') ?? NotificationType::REMINDER;
                    $notification->formattedTimestamp = DateHelper::formatTimestamp($notification->created_at);
                    return $notification;
                });
        }, 'Unable to load notifications.', ['user_id' => $userId]);
    }

    public function getUnreadCount(int $userId): ServiceResponse
    {
        return $this->execute(function () use ($userId) {
            return DatabaseNotification::where('notifiable_id', $userId)
                ->whereNull('read_at')
                ->count();
        }, 'Unable to count unread notifications.', ['user_id' => $userId]);
    }

    public function markAsRead(int $userId, string $notificationId): ServiceResponse
    {
        return $this->execute(function () use ($userId, $notificationId) {
            $notification = DatabaseNotification::where('id', $notificationId)
                ->where('notifiable_id', $userId)
                ->first();

            if ($notification && !$notification->read_at) {
                $notification->markAsRead();
            }

            return null;
        }, 'Unable to mark notification as read.', ['user_id' => $userId], [], 'Notification marked as read!');
    }

    public function markAllAsRead(int $userId): ServiceResponse
    {
        return $this->execute(function () use ($userId) {
            DatabaseNotification::where('notifiable_id', $userId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            return null;
        }, 'Unable to mark notifications as read.', ['user_id' => $userId], [], 'Marked all notifications as read!');
    }

    public function delete(int $userId, string $notificationId): ServiceResponse
    {
        return $this->execute(function () use ($userId, $notificationId) {
            DatabaseNotification::where('notifiable_id', $userId)
                ->where('id', $notificationId)
                ->delete();

            return null;
        }, 'Unable to delete notification.', ['user_id' => $userId], [], 'Deleted notification!');
    }

    public function deleteAll(int $userId): ServiceResponse
    {
        return $this->execute(function () use ($userId) {
            DatabaseNotification::where('notifiable_id', $userId)->delete();

            return null;
        }, 'Unable to delete notifications.', ['user_id' => $userId], [], 'Deleted all notifications!');
    }

    public function notifyUser(int $userId, string $message, NotificationType $type): ServiceResponse
    {
        return $this->execute(function () use ($userId, $message, $type) {
            User::findOrFail($userId)->notify(new ExpenseReminderNotification($message, $type));

            return null;
        }, 'Unable to send notification.', ['user_id' => $userId], $this->notFound('User not found.'));
    }
}
