<?php

namespace App\Services\Expense;

use App\Models\Expense;
use App\Services\Notifications\NotificationServiceInterface;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\ExpenseCategory;
use App\Utils\Enums\NotificationType;
use App\Utils\Helpers\ExpenseHelper;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ExpenseService extends BaseService implements ExpenseServiceInterface
{
    public function __construct(private readonly NotificationServiceInterface $notificationService)
    {
    }

    public function paginateForUser(int $userId, array $params): ServiceResponse
    {
        return $this->execute(function () use ($userId, $params) {
            $filter = $params['filter'] ?? 'all';
            $search = $params['search'] ?? null;
            $page = $params['current_page'] ?? 1;
            $perPage = $params['per_page'] ?? 10;
            $from = $params['from'] ?? null;
            $to = $params['to'] ?? null;
            $direction = ($params['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc';

            $query = Expense::where('user_id', $userId);

            if ($from) {
                $query->whereDate('date', '>=', $from);
            }

            if ($to) {
                $query->whereDate('date', '<=', $to);
            }

            if ($filter && $filter !== 'all') {
                $query->where('category', '=', ExpenseCategory::from($filter));
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            }

            return $query->orderBy('date', $direction)
                ->orderBy('created_at', $direction)
                ->paginate($perPage, ['*'], 'page', $page);
        }, 'Unable to load expenses.', ['user_id' => $userId]);
    }

    public function loadGroupedPage(int $userId, array $params, Collection $existingGroups): ServiceResponse
    {
        $result = $this->paginateForUser($userId, $params);
        if ($result->failed()) {
            return $result;
        }

        $paginator = $result->data;

        // Group the new page by year-month and merge it into the loaded groups
        $newGroups = $paginator->getCollection()->groupBy(
            fn ($expense) => Carbon::parse($expense->date)->format('Y - F')
        );

        $groups = collect($existingGroups);
        foreach ($newGroups as $month => $group) {
            $existing = collect($groups->get($month, collect()));
            $groups[$month] = $existing->concat($group)->unique('id');
        }

        return $this->success([
            'groups' => $groups,
            'totals' => $groups->map(fn ($group) => $group->sum('amount')),
            'total' => $paginator->total(),
            'hasMorePages' => $paginator->hasMorePages(),
        ]);
    }

    public function find(int $userId, int $expenseId): ServiceResponse
    {
        return $this->execute(
            fn () => Expense::where('id', $expenseId)->where('user_id', $userId)->firstOrFail(),
            'Unable to load expense.',
            ['user_id' => $userId, 'expense_id' => $expenseId],
            $this->notFound('Expense not found.')
        );
    }

    public function create(int $userId, array $data): ServiceResponse
    {
        return $this->execute(function () use ($userId, $data) {
            $expense = Expense::create(array_merge($this->prepare($data), ['user_id' => $userId]));

            $message = "A new expense {$expense->name} added on {$expense->created_at->format('Y-m-d h:i A')}";
            $this->notificationService->notifyUser($userId, $message, NotificationType::INFO);

            return $expense;
        }, 'Unable to add expense.', ['user_id' => $userId], [], 'Expense added successfully!');
    }

    public function update(int $userId, int $expenseId, array $data): ServiceResponse
    {
        return $this->execute(function () use ($userId, $expenseId, $data) {
            $expense = Expense::where('id', $expenseId)->where('user_id', $userId)->firstOrFail();
            $expense->update($this->prepare($data));

            return $expense;
        },
            'Unable to update expense.',
            ['user_id' => $userId, 'expense_id' => $expenseId],
            $this->notFound('Expense not found.'),
            'Expense updated successfully!'
        );
    }

    public function delete(int $userId, int $expenseId): ServiceResponse
    {
        return $this->execute(function () use ($userId, $expenseId) {
            Expense::where('id', $expenseId)->where('user_id', $userId)->firstOrFail()->delete();

            return null;
        },
            'Unable to delete expense.',
            ['user_id' => $userId, 'expense_id' => $expenseId],
            $this->notFound('Expense not found.'),
            'Expense deleted successfully!'
        );
    }

    private function prepare(array $data): array
    {
        return [
            'name' => Str::title($data['name']),
            'amount' => $data['amount'],
            'date' => $data['date'],
            'category' => $data['category'],
            'notes' => !empty($data['notes'])
                ? $data['notes']
                : ExpenseHelper::generateDefaultNote($data['category'], $data['name']),
        ];
    }
}
