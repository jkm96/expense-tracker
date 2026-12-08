<?php

namespace App\Services\Expense;

use App\Support\ServiceResponse;

interface RecurringExpenseServiceInterface
{
    /** data: Collection of the user's recurring expenses, newest first. */
    public function listForUser(int $userId, string $categoryFilter = 'all', string $frequencyFilter = 'all', ?string $search = null): ServiceResponse;

    /** data: RecurringExpense with its generated expenses. */
    public function find(int $userId, int $recurringExpenseId): ServiceResponse;

    /** data: the form fields (name, amount, category, start_date, frequency, days, dayOfWeek, dayOfMonth). */
    public function toFormData(int $userId, int $recurringExpenseId): ServiceResponse;

    /** $data: name, amount, category, start_date, frequency, days (short keys), dayOfWeek, dayOfMonth. */
    public function create(int $userId, array $data): ServiceResponse;

    public function update(int $userId, int $recurringExpenseId, array $data): ServiceResponse;

    public function toggleActive(int $userId, int $recurringExpenseId): ServiceResponse;

    public function delete(int $userId, int $recurringExpenseId): ServiceResponse;

    /** Generates the expenses that are due now. meta: processed, skipped, failed. */
    public function processDue(): ServiceResponse;
}
