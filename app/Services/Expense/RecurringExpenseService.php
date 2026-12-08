<?php

namespace App\Services\Expense;

use App\Events\ExpenseReminderEvent;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Services\Notifications\NotificationServiceInterface;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Constants\WeekDays;
use App\Utils\Enums\AuditAction;
use App\Utils\Enums\ExpenseFrequency;
use App\Utils\Enums\NotificationType;
use App\Utils\Helpers\ExpenseHelper;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RecurringExpenseService extends BaseService implements RecurringExpenseServiceInterface
{
    private const NOT_FOUND = 'Recurring expense not found.';

    public function __construct(private readonly NotificationServiceInterface $notificationService)
    {
    }

    public function listForUser(int $userId, string $categoryFilter = 'all', string $frequencyFilter = 'all', ?string $search = null): ServiceResponse
    {
        return $this->execute(function () use ($userId, $categoryFilter, $frequencyFilter, $search) {
            $query = RecurringExpense::where('user_id', $userId);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            }

            if ($categoryFilter !== 'all') {
                $query->where('category', $categoryFilter);
            }

            if ($frequencyFilter !== 'all') {
                $query->where('frequency', $frequencyFilter);
            }

            return $query->orderBy('created_at', 'desc')->get();
        }, 'Unable to load recurring expenses.', ['user_id' => $userId]);
    }

    public function find(int $userId, int $recurringExpenseId): ServiceResponse
    {
        return $this->execute(
            fn () => $this->findOwned($userId, $recurringExpenseId, withGenerated: true),
            'Unable to load recurring expense.',
            ['user_id' => $userId, 'recurring_expense_id' => $recurringExpenseId],
            $this->notFound(self::NOT_FOUND)
        );
    }

    public function toFormData(int $userId, int $recurringExpenseId): ServiceResponse
    {
        return $this->execute(function () use ($userId, $recurringExpenseId) {
            $recurringExpense = $this->findOwned($userId, $recurringExpenseId);

            $form = [
                'name' => $recurringExpense->name,
                'amount' => $recurringExpense->amount,
                'category' => $recurringExpense->category->value,
                'start_date' => Carbon::parse($recurringExpense->start_date)->toDateTimeString(),
                'frequency' => $recurringExpense->frequency->value,
                'days' => [],
                'dayOfWeek' => null,
                'dayOfMonth' => null,
            ];

            $scheduleConfig = $recurringExpense->schedule();
            if ($scheduleConfig) {
                switch ($form['frequency']) {
                    case ExpenseFrequency::DAILY->value:
                        $form['days'] = collect($scheduleConfig['days'])
                            ->map(fn ($day) => $this->mapFullToShortDay($day))
                            ->toArray();
                        break;

                    case ExpenseFrequency::WEEKLY->value:
                        $form['dayOfWeek'] = strtolower($scheduleConfig['day_of_week'] ?? '');
                        break;

                    case ExpenseFrequency::MONTHLY->value:
                        // The form picks a date: show the next one on the stored day
                        $form['dayOfMonth'] = empty($scheduleConfig['day_of_month']) ? null
                            : ExpenseHelper::nextMonthlyOccurrence(
                                Carbon::now(),
                                (int)$scheduleConfig['day_of_month'],
                                $recurringExpense->start_date->format('H:i:s')
                            )->format('Y-m-d\\TH:i');
                        break;
                }
            }

            return $form;
        },
            'Unable to load recurring expense.',
            ['user_id' => $userId, 'recurring_expense_id' => $recurringExpenseId],
            $this->notFound(self::NOT_FOUND)
        );
    }

    public function create(int $userId, array $data): ServiceResponse
    {
        return $this->execute(function () use ($userId, $data) {
            $recurringExpense = RecurringExpense::create(array_merge($this->prepare($data), [
                'user_id' => $userId,
                'is_active' => true,
            ]));

            $message = "A new recurring expense {$recurringExpense->name} added on {$recurringExpense->created_at->format('Y-m-d h:i A')}";
            $this->notificationService->notifyUser($userId, $message, NotificationType::INFO);

            return $recurringExpense;
        }, 'Unable to add recurring expense.', ['user_id' => $userId], [], 'Recurring expense added successfully!');
    }

    public function update(int $userId, int $recurringExpenseId, array $data): ServiceResponse
    {
        return $this->execute(function () use ($userId, $recurringExpenseId, $data) {
            $recurringExpense = $this->findOwned($userId, $recurringExpenseId);
            $recurringExpense->update(array_merge($this->prepare($data), [
                'last_processed_at' => null,
            ]));

            return $recurringExpense;
        },
            'Unable to update recurring expense.',
            ['user_id' => $userId, 'recurring_expense_id' => $recurringExpenseId],
            $this->notFound(self::NOT_FOUND),
            'Recurring expense updated successfully!'
        );
    }

    public function toggleActive(int $userId, int $recurringExpenseId): ServiceResponse
    {
        return $this->execute(function () use ($userId, $recurringExpenseId) {
            $recurringExpense = $this->findOwned($userId, $recurringExpenseId);
            $recurringExpense->update(['is_active' => !$recurringExpense->is_active]);

            $status = $recurringExpense->is_active ? 'resumed' : 'stopped';

            return $this->success($recurringExpense, "Recurring expense has been {$status}.");
        },
            'Unable to update recurring expense status.',
            ['user_id' => $userId, 'recurring_expense_id' => $recurringExpenseId],
            $this->notFound(self::NOT_FOUND)
        );
    }

    public function delete(int $userId, int $recurringExpenseId): ServiceResponse
    {
        return $this->execute(function () use ($userId, $recurringExpenseId) {
            $this->findOwned($userId, $recurringExpenseId)->delete();

            return null;
        },
            'Unable to delete recurring expense.',
            ['user_id' => $userId, 'recurring_expense_id' => $recurringExpenseId],
            $this->notFound(self::NOT_FOUND),
            'Recurring expense deleted successfully!'
        );
    }

    public function processDue(): ServiceResponse
    {
        return $this->execute(function () {
            $logger = Log::channel('commandlog');
            $counts = ['processed' => 0, 'skipped' => 0, 'failed' => 0];

            $now = Carbon::now();
            $graceWindow = $now->copy()->subMinutes(config('app.recurring_process_grace_minutes'));

            $recurringExpenses = RecurringExpense::where('is_active', true)
                ->where('next_process_at', '<=', $now)
                ->where('next_process_at', '>=', $graceWindow)
                ->where(function ($query) {
                    $query->whereNull('last_processed_at')
                        ->orWhereColumn('next_process_at', '>', 'last_processed_at');
                })
                ->get();

            foreach ($recurringExpenses as $recurring) {
                try {
                    $logger->info("Processing: {$recurring->name}");

                    if ($this->processOne($recurring, $now)) {
                        $counts['processed']++;
                        $logger->info("Processed: {$recurring->name}");
                    } else {
                        $counts['skipped']++;
                        $logger->info("Skipping duplicate expense for: {$recurring->name} on {$now->toDateString()}");
                    }
                } catch (Exception $e) {
                    $counts['failed']++;
                    $logger->error("Failed to process {$recurring->name}: " . $e->getMessage());
                }
            }

            return $this->success(null, 'Finished processing recurring expenses.', $counts);
        }, 'Unable to process recurring expenses.');
    }

    /**
     * Generates today's expense for $recurring and schedules the next run.
     * Returns false when today's expense already exists.
     */
    private function processOne(RecurringExpense $recurring, Carbon $now): bool
    {
        $alreadyExists = Expense::where('recurring_expense_id', $recurring->id)
            ->whereDate('date', $now->toDateString())
            ->where('name', $recurring->name)
            ->exists();

        if ($alreadyExists) {
            return false;
        }

        Expense::create([
            'user_id' => $recurring->user_id,
            'recurring_expense_id' => $recurring->id,
            'name' => $recurring->name,
            'amount' => $recurring->amount,
            'category' => $recurring->category,
            'notes' => $recurring->notes,
            'date' => $now->toDateString(),
        ]);

        $scheduleConfig = $recurring->schedule();
        $lastProcessed = $recurring->last_processed_at ?? $recurring->start_date ?? now();

        $nextProcessTime = ExpenseHelper::calculateNextProcessTime(
            $recurring->name,
            $recurring->frequency,
            $recurring->start_date,
            $lastProcessed,
            $scheduleConfig
        );

        $recurring->update([
            'last_processed_at' => $now->toDateTimeString(),
            'next_process_at' => $nextProcessTime->toDateTimeString(),
        ]);

        $user = User::findOrFail($recurring->user_id);

        AuditLog::log(
            AuditAction::COMMAND_EXECUTION,
            'System',
            $user->id,
            "Recurring expense processed successfully",
            'RecurringExpense',
            $recurring->id,
            ['name' => $recurring->name, 'amount' => $recurring->amount]
        );

        $message = "Your recurring expense: {$recurring->name} has been processed successfully at: {$now->format('Y-m-d h:i A')}";
        $this->notificationService->notifyUser($user->id, $message, NotificationType::ALERT);

        // Send real-time event
        event(new ExpenseReminderEvent($user->id, $message, NotificationType::REMINDER));

        return true;
    }

    private function findOwned(int $userId, int $recurringExpenseId, bool $withGenerated = false): RecurringExpense
    {
        $query = RecurringExpense::where('id', $recurringExpenseId)->where('user_id', $userId);

        if ($withGenerated) {
            $query->with('generatedExpenses');
        }

        return $query->firstOrFail();
    }

    /** Builds the stored attributes (schedule and next run included) from the form fields. */
    private function prepare(array $data): array
    {
        $frequency = $data['frequency'];

        $fullDays = collect($data['days'] ?? [])
            ->map(fn ($shortDay) => $this->mapShortToFullDay($shortDay))
            ->toArray();

        // Monthly: the form picks a date, only its day of the month is kept
        $dayOfMonth = $frequency === ExpenseFrequency::MONTHLY->value && !empty($data['dayOfMonth'])
            ? (int)Carbon::parse($data['dayOfMonth'])->day
            : null;

        $scheduleConfig = [
            'days' => $frequency === ExpenseFrequency::DAILY->value ? $fullDays : null,
            'day_of_week' => $frequency === ExpenseFrequency::WEEKLY->value ? ($data['dayOfWeek'] ?? null) : null,
            'day_of_month' => $dayOfMonth,
        ];

        return [
            'name' => Str::title($data['name']),
            'amount' => $data['amount'],
            'category' => $data['category'],
            'notes' => ExpenseHelper::generateDefaultNote($data['category'], $data['name']),
            'start_date' => $data['start_date'],
            'frequency' => $frequency,
            'schedule_config' => $scheduleConfig,
            'next_process_at' => $this->computeNextProcessAt($data, $scheduleConfig),
        ];
    }

    private function computeNextProcessAt(array $data, array $schedule): Carbon
    {
        $startDate = Carbon::parse($data['start_date']);

        // First time ever: start_date is in the future and a valid execution day
        if ($startDate->isFuture() && ExpenseHelper::isExecutionDay($startDate, $schedule)) {
            return $startDate;
        }

        // Otherwise calculate from the start date, as nothing has been processed yet
        return ExpenseHelper::calculateNextProcessTime(
            $data['name'],
            ExpenseFrequency::from($data['frequency']),
            $data['start_date'],
            $startDate->toDateTimeString(),
            $schedule
        );
    }

    private function mapShortToFullDay($shortDay): string
    {
        return WeekDays::SHORT_TO_FULL[$shortDay] ?? ucfirst($shortDay);
    }

    private function mapFullToShortDay($fullDay): string
    {
        return array_search($fullDay, WeekDays::SHORT_TO_FULL) ?: strtolower(substr($fullDay, 0, 3));
    }
}
