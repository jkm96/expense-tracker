<?php

namespace App\Utils\Helpers;

class Money
{
    /** Formats an amount for display, e.g. "KES 1,250.00". */
    public static function format(float|int|string|null $amount, ?string $currency = null): string
    {
        return self::currency($currency) . ' ' . number_format((float)$amount, 2);
    }

    public static function currency(?string $currency = null): string
    {
        return $currency ?? config('app.currency', 'KES');
    }
}
