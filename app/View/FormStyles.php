<?php

namespace App\View;

/** Shared Tailwind classes for form controls (used by the x-input/x-select/x-textarea components). */
class FormStyles
{
    public static function control(bool $invalid = false): string
    {
        $base = 'block w-full rounded-md bg-white px-3 py-2 text-sm text-gray-900 shadow-sm '
            . 'placeholder:text-gray-400 disabled:cursor-not-allowed disabled:opacity-60 '
            . 'dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 ';

        return $base . ($invalid
            ? 'border-red-500 focus:border-red-500 focus:ring-red-500 dark:border-red-500'
            : 'border-gray-300 focus:border-brand-500 focus:ring-brand-500 dark:border-gray-600');
    }
}
