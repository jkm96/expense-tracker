<?php

namespace App\Services\Export;

use App\Support\ServiceResponse;

interface ExportServiceInterface
{
    /** data: the download response for the user's expenses. */
    public function expenses(int $userId, string $startDate, string $endDate, ?string $category): ServiceResponse;

    /** data: the download response for the user's recurring expenses. */
    public function recurringExpenses(int $userId, string $startDate, string $endDate, ?string $category, ?string $frequency): ServiceResponse;
}
