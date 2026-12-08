<?php

namespace App\Services\Export;

use App\Exports\ExpensesExport;
use App\Exports\RecurringExpensesExport;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class ExportService extends BaseService implements ExportServiceInterface
{
    public function expenses(int $userId, string $startDate, string $endDate, ?string $category): ServiceResponse
    {
        return $this->execute(function () use ($userId, $startDate, $endDate, $category) {
            $fileName = $category . '_expenses_' .
                Carbon::parse($startDate)->format('Ymd') . '_to_' .
                Carbon::parse($endDate)->format('Ymd') . '.xlsx';

            return Excel::download(new ExpensesExport($userId, $startDate, $endDate, $category), $fileName);
        }, 'Unable to export expenses.', ['user_id' => $userId], [], 'Expense exported successfully!');
    }

    public function recurringExpenses(int $userId, string $startDate, string $endDate, ?string $category, ?string $frequency): ServiceResponse
    {
        return $this->execute(function () use ($userId, $startDate, $endDate, $category, $frequency) {
            $fileName = 'recurring_expenses_' . Carbon::now()->format('Ymd_His') . '.xlsx';

            return Excel::download(
                new RecurringExpensesExport($userId, $startDate, $endDate, $category, $frequency),
                $fileName
            );
        }, 'Unable to export recurring expenses.', ['user_id' => $userId], [], 'Records exported successfully!');
    }
}
