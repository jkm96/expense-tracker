<?php

namespace App\Services\Expense;

use App\Support\ServiceResponse;
use Illuminate\Support\Collection;

interface ExpenseServiceInterface
{
    /** data: LengthAwarePaginator of the user's expenses (params: filter, search, current_page, per_page). */
    public function paginateForUser(int $userId, array $params): ServiceResponse;

    /**
     * Loads a page and merges it into the already loaded year-month groups.
     * data: ['groups' => Collection, 'totals' => Collection, 'total' => int, 'hasMorePages' => bool]
     */
    public function loadGroupedPage(int $userId, array $params, Collection $existingGroups): ServiceResponse;

    public function find(int $userId, int $expenseId): ServiceResponse;

    public function create(int $userId, array $data): ServiceResponse;

    public function update(int $userId, int $expenseId, array $data): ServiceResponse;

    public function delete(int $userId, int $expenseId): ServiceResponse;
}
