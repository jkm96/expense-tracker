<?php

namespace Tests\Unit\Helpers;

use App\Utils\Enums\ExpenseFrequency;
use App\Utils\Helpers\ExpenseHelper;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ExpenseHelperTest extends TestCase
{
    public function test_monthly_occurrence_later_this_month(): void
    {
        $next = ExpenseHelper::nextMonthlyOccurrence(Carbon::parse('2027-01-15 09:00'), 31, '08:00:00');

        $this->assertSame('2027-01-31 08:00:00', $next->toDateTimeString());
    }

    public function test_monthly_occurrence_clamps_to_the_end_of_a_short_month(): void
    {
        $next = ExpenseHelper::nextMonthlyOccurrence(Carbon::parse('2027-01-31 08:01'), 31, '08:00:00');

        $this->assertSame('2027-02-28 08:00:00', $next->toDateTimeString());
    }

    public function test_monthly_next_run_after_processing_does_not_overflow(): void
    {
        $next = ExpenseHelper::calculateNextProcessTime(
            'Rent', ExpenseFrequency::MONTHLY, '2026-12-31 08:00:00', '2027-01-31 08:01:00', ['day_of_month' => 31]
        );

        $this->assertSame('2027-02-28 08:00:00', $next->toDateTimeString());
    }

    public function test_weekly_next_run_counts_from_the_last_run(): void
    {
        // 2027-01-08 is a Friday, long after "now" in any test
        $next = ExpenseHelper::calculateNextProcessTime(
            'Gym', ExpenseFrequency::WEEKLY, '2026-12-11 08:00:00', '2027-01-08 08:01:00', ['day_of_week' => 'friday']
        );

        $this->assertSame('2027-01-15 08:00:00', $next->toDateTimeString());
    }

    public function test_execution_day_checks_every_schedule_kind(): void
    {
        $wednesday31st = Carbon::parse('2025-12-31'); // a Wednesday

        $this->assertTrue(ExpenseHelper::isExecutionDay($wednesday31st, ['days' => ['Wednesday']]));
        $this->assertFalse(ExpenseHelper::isExecutionDay($wednesday31st, ['days' => ['Friday']]));

        $this->assertTrue(ExpenseHelper::isExecutionDay($wednesday31st, ['day_of_week' => 'wednesday']));
        $this->assertFalse(ExpenseHelper::isExecutionDay($wednesday31st, ['day_of_week' => 'friday']));

        $this->assertTrue(ExpenseHelper::isExecutionDay($wednesday31st, ['day_of_month' => 31]));
        $this->assertFalse(ExpenseHelper::isExecutionDay($wednesday31st, ['day_of_month' => 30]));
        $this->assertTrue(ExpenseHelper::isExecutionDay(Carbon::parse('2027-02-28'), ['day_of_month' => 31]));

        $this->assertTrue(ExpenseHelper::isExecutionDay($wednesday31st, []));
    }
}
