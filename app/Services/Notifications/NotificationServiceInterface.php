<?php

namespace App\Services\Notifications;

use App\Support\ServiceResponse;
use App\Utils\Enums\NotificationType;

interface NotificationServiceInterface
{
    public function retrieveAll(int $userId, int $perPage): ServiceResponse;

    public function getUnreadCount(int $userId): ServiceResponse;

    public function markAsRead(int $userId, string $notificationId): ServiceResponse;

    public function markAllAsRead(int $userId): ServiceResponse;

    public function delete(int $userId, string $notificationId): ServiceResponse;

    public function deleteAll(int $userId): ServiceResponse;

    public function notifyUser(int $userId, string $message, NotificationType $type): ServiceResponse;
}
