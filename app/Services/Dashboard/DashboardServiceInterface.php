<?php

namespace App\Services\Dashboard;

use App\Support\ServiceResponse;

interface DashboardServiceInterface
{
    /** data: totals, top category and the five latest expenses. */
    public function getDashboardData(int $userId): ServiceResponse;

    /** data: ['labels' => [...], 'series' => [...]] per week of $month (Y-m). */
    public function monthlyChart(int $userId, string $month): ServiceResponse;

    /** data: ['labels' => [...], 'series' => [...]] per month of $year. */
    public function yearlyChart(int $userId, int|string $year): ServiceResponse;

    /** data: ['pieLabels' => [...], 'pieData' => [...]] for a month ($type monthly) or a year. */
    public function pieChart(int $userId, string $type, string $month, int|string $year): ServiceResponse;
}
