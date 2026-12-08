<?php

use App\Utils\Enums\ExpenseCategory;
use App\Utils\Helpers\CategoryHelper;

if (!function_exists('get_category_color')) {
    function get_category_color(ExpenseCategory $category): array
    {
        return CategoryHelper::getCategoryColor($category);
    }
}

if (!function_exists('money')) {
    /** Formats an amount with the app currency, e.g. "KES 1,250.00". */
    function money(float|int|string|null $amount): string
    {
        return \App\Utils\Helpers\Money::format($amount);
    }
}

if (!function_exists('format_date')) {
    function format_date(\DateTimeInterface|string|null $value): string
    {
        return \App\Utils\Helpers\DateHelper::date($value);
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(\DateTimeInterface|string|null $value): string
    {
        return \App\Utils\Helpers\DateHelper::dateTime($value);
    }
}
