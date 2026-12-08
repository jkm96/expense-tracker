<?php

namespace App\Utils\Enums;

enum NotificationType: string
{
    case REMINDER = 'reminder';
    case ANNOUNCEMENT = 'announcement';
    case ALERT = 'alert';
    case SYSTEM = 'system';
    case INFO = 'info';

    /**
     * Get the corresponding badge color class.
     */
    public function badgeColor(): string
    {
        return match($this) {
            self::REMINDER => 'text-blue-600 dark:text-blue-400',
            self::ANNOUNCEMENT => 'text-yellow-700 dark:text-yellow-400',
            self::ALERT => 'text-red-600 dark:text-red-400',
            self::SYSTEM => 'text-orange-600 dark:text-orange-400',
            self::INFO => 'text-green-700 dark:text-green-400',
        };
    }
}
