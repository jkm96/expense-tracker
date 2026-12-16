<?php

namespace App\Utils\Helpers;

use App\Utils\Enums\ExpenseCategory;
use App\Utils\Enums\ExpenseFrequency;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ExpenseHelper
{
    public static function calculateNextProcessTime(string $expenseName,ExpenseFrequency $frequency, string $startDate, string $lastProcessed, array $scheduleConfig = []): Carbon
    {
        $lastProcessed = Carbon::parse($lastProcessed);
        $originalTime = Carbon::parse($startDate)->format('H:i:s');
        return match ($frequency) {
            ExpenseFrequency::DAILY => self::getNextDailyProcessTime($lastProcessed, $scheduleConfig, $originalTime),
            ExpenseFrequency::WEEKLY => self::getNextWeeklyProcessTime($lastProcessed, $scheduleConfig, $originalTime),
            ExpenseFrequency::MONTHLY => self::getNextMonthlyProcessTime($lastProcessed, $scheduleConfig, $originalTime),
            default => throw new InvalidArgumentException("Invalid frequency"),
        };
    }

    /**
     * The first scheduled moment strictly after $after: $after's own day counts
     * when its run time is still ahead and the day matches the schedule.
     */
    public static function firstOccurrenceAfter(ExpenseFrequency $frequency, string $startDate, array $scheduleConfig, Carbon $after): Carbon
    {
        $timeOfDay = Carbon::parse($startDate)->format('H:i:s');
        $candidate = $after->copy()->setTimeFromTimeString($timeOfDay);

        if ($candidate->greaterThan($after) && self::isExecutionDay($candidate, $scheduleConfig)) {
            return $candidate;
        }

        return self::calculateNextProcessTime('', $frequency, $startDate, $candidate->toDateTimeString(), $scheduleConfig);
    }

    private static function getNextDailyProcessTime(Carbon $lastProcessed, array $scheduleConfig,string $timeOfDay): Carbon
    {
        $days = $scheduleConfig['days'] ?? [];
        $validDays = collect($days)->map(fn($d) => strtolower($d))->toArray();

        $next = $lastProcessed->copy()->addDay()->setTimeFromTimeString($timeOfDay);

        for ($i = 0; $i < 7; $i++) {
            if (in_array(strtolower($next->format('l')), $validDays) && $next->greaterThan($lastProcessed)) {
                return $next;
            }

            $next->addDay();
        }

        return $lastProcessed->copy()->addDay()->setTimeFromTimeString($timeOfDay);
    }

    private static function getNextWeeklyProcessTime(Carbon $lastProcessed, array $scheduleConfig, string $timeOfDay): Carbon
    {
        $dayOfWeek = $scheduleConfig['day_of_week'] ?? null;

        if ($dayOfWeek) {
            // The chosen weekday after the last run (not after "now")
            return $lastProcessed->copy()->next(ucfirst($dayOfWeek))->setTimeFromTimeString($timeOfDay);
        }

        return $lastProcessed->copy()->addWeek()->setTimeFromTimeString($timeOfDay);
    }

    private static function getNextMonthlyProcessTime(Carbon $lastProcessed, array $scheduleConfig, string $timeOfDay): Carbon
    {
        $dayOfMonth = $scheduleConfig['day_of_month'] ?? null;

        if ($dayOfMonth) {
            return self::nextMonthlyOccurrence($lastProcessed, (int)$dayOfMonth, $timeOfDay);
        }

        return $lastProcessed->copy()->addMonthNoOverflow()->setTimeFromTimeString($timeOfDay);
    }

    /**
     * The first moment after $after that falls on $dayOfMonth at $timeOfDay.
     * Days past the end of a short month run on its last day (31 => 30 April, 28/29 February).
     */
    public static function nextMonthlyOccurrence(Carbon $after, int $dayOfMonth, string $timeOfDay): Carbon
    {
        $candidate = self::onDayOfMonth($after->copy(), $dayOfMonth)->setTimeFromTimeString($timeOfDay);

        if ($candidate->lessThanOrEqualTo($after)) {
            $candidate = self::onDayOfMonth($after->copy()->startOfMonth()->addMonthNoOverflow(), $dayOfMonth)
                ->setTimeFromTimeString($timeOfDay);
        }

        return $candidate;
    }

    private static function onDayOfMonth(Carbon $date, int $dayOfMonth): Carbon
    {
        return $date->setDay(min($dayOfMonth, $date->daysInMonth));
    }

    /**
     * Whether $date matches the schedule: one of the chosen days (daily),
     * the chosen weekday (weekly) or the chosen day of the month (monthly).
     */
    public static function isExecutionDay(Carbon $date, array $scheduleConfig): bool
    {
        $dayName = strtolower($date->format('l')); // e.g., 'wednesday'

        if (!empty($scheduleConfig['days'])) {
            return in_array($dayName, array_map('strtolower', $scheduleConfig['days']));
        }

        if (!empty($scheduleConfig['day_of_week'])) {
            return $dayName === strtolower($scheduleConfig['day_of_week']);
        }

        if (!empty($scheduleConfig['day_of_month'])) {
            return $date->day === min((int)$scheduleConfig['day_of_month'], $date->daysInMonth);
        }

        return true;
    }

    public static function generateDefaultNote(string $category, string $name): string
    {
        $formattedName = Str::title($name);

        return match ($category) {
            ExpenseCategory::FOOD->value => "Purchased food items: $formattedName",
            ExpenseCategory::TRANSPORT->value => "Transport expense for: $formattedName",
            ExpenseCategory::CLOTHING->value => "Bought clothing or accessories: $formattedName",
            ExpenseCategory::UTILITIES->value => "Utility payment for: $formattedName",
            ExpenseCategory::KNOWLEDGE->value => "Invested in learning materials: $formattedName",
            ExpenseCategory::LIFESTYLE->value => "Personal purchase: $formattedName",
            ExpenseCategory::OTHER->value => "Miscellaneous expense: $formattedName",
            default => "Expense recorded for $formattedName",
        };
    }
}
