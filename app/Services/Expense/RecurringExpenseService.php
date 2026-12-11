<?php

namespace App\Services\Expense;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\RecurringExpense;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RecurringExpenseService extends BaseService implements RecurringExpenseServiceInterface
{
    private const NOT_FOUND = 'Recurring expense not found.';

    /** Most occurrences one run will backfill for a single recurring expense; the rest follow next run. */
    private const MAX_OCCURRENCES_PER_RUN = 400;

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
            $recurringExpense = RecurringExpense::create(array_merge($this->prepare($data, isUpdate: false), [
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
            $recurringExpense->update($this->prepare($data, isUpdate: true));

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
            $changes = ['is_active' => !$recurringExpense->is_active];

            // Resuming: carry on from the next run (never before the start date),
            // without backfilling the paused period
            if ($changes['is_active']) {
                $changes['next_process_at'] = ExpenseHelper::firstOccurrenceAfter(
                    $recurringExpense->frequency,
                    $recurringExpense->start_date->toDateTimeString(),
                    $recurringExpense->schedule(),
                    Carbon::now()->max($recurringExpense->start_date->copy()->subSecond())
                );
            }

            $recurringExpense->update($changes);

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

            // Everything overdue, however late: missed runs are backfilled, not dropped
            $recurringExpenses = RecurringExpense::where('is_active', true)
                ->whereNotNull('next_process_at')
                ->where('next_process_at', '<=', $now)
                ->get();

            foreach ($recurringExpenses as $recurring) {
                $generatedDates = [];

                try {
                    $logger->info("Processing: {$recurring->name}");

                    for ($i = 0; $i < self::MAX_OCCURRENCES_PER_RUN; $i++) {
                        $occurrence = $this->processNextOccurrence($recurring->id, $now);

                        if ($occurrence === null) {
                            break; // nothing left due
                        }

                        if ($occurrence['created']) {
                            $counts['processed']++;
                            $generatedDates[] = $occurrence['date'];
                        } else {
                            $counts['skipped']++;
                            $logger->info("Skipping duplicate expense for: {$recurring->name} on {$occurrence['date']}");
                        }
                    }
                } catch (Exception $e) {
                    $counts['failed']++;
                    $logger->error("Failed to process {$recurring->name}: " . $e->getMessage());
                }

                if ($generatedDates) {
                    $this->reportProcessed($recurring, $generatedDates);
                    $logger->info("Processed: {$recurring->name} (" . implode(', ', $generatedDates) . ')');
                }
            }

            return $this->success(null, 'Finished processing recurring expenses.', $counts);
        }, 'Unable to process recurring expenses.');
    }

    /**
     * Generates the expense for the recurring expense's next due occurrence and
     * moves the schedule past it, atomically. Returns null when nothing is due,
     * otherwise the occurrence date and whether an expense was created (false when
     * one already existed for that date: the schedule still moves on).
     *
     * @return array{date: string, created: bool}|null
     */
    private function processNextOccurrence(int $recurringExpenseId, Carbon $now): ?array
    {
        return DB::transaction(function () use ($recurringExpenseId, $now) {
            $recurring = RecurringExpense::whereKey($recurringExpenseId)->lockForUpdate()->first();

            if (!$recurring || !$recurring->is_active || !$recurring->next_process_at || $recurring->next_process_at->greaterThan($now)) {
                return null;
            }

            $dueAt = $recurring->next_process_at->copy();
            $date = $dueAt->toDateString();

            $alreadyExists = Expense::where('recurring_expense_id', $recurring->id)
                ->whereDate('date', $date)
                ->exists();

            if (!$alreadyExists) {
                Expense::create([
                    'user_id' => $recurring->user_id,
                    'recurring_expense_id' => $recurring->id,
                    'name' => $recurring->name,
                    'amount' => $recurring->amount,
                    'category' => $recurring->category,
                    'notes' => $recurring->notes,
                    'date' => $date,
                ]);
            }

            // The next run follows the occurrence just handled, not the time it was handled
            $recurring->update([
                'last_processed_at' => $now->toDateTimeString(),
                'next_process_at' => ExpenseHelper::calculateNextProcessTime(
                    $recurring->name,
                    $recurring->frequency,
                    $recurring->start_date->toDateTimeString(),
                    $dueAt->toDateTimeString(),
                    $recurring->schedule()
                )->toDateTimeString(),
            ]);

            return ['date' => $date, 'created' => !$alreadyExists];
        });
    }

    /** One audit entry and one notification per run, however many occurrences were backfilled. */
    private function reportProcessed(RecurringExpense $recurring, array $dates): void
    {
        AuditLog::log(
            AuditAction::COMMAND_EXECUTION,
            'System',
            $recurring->user_id,
            "Recurring expense processed successfully",
            'RecurringExpense',
            $recurring->id,
            ['name' => $recurring->name, 'amount' => $recurring->amount, 'dates' => $dates]
        );

        $format = fn (string $date) => Carbon::parse($date)->format('M j, Y');
        $message = count($dates) === 1
            ? "Your recurring expense: {$recurring->name} has been recorded for {$format($dates[0])}"
            : sprintf(
                'Your recurring expense: %s has been recorded for %d missed occurrences (%s to %s)',
                $recurring->name,
                count($dates),
                $format(reset($dates)),
                $format(end($dates))
            );

        $this->notificationService->notifyUser($recurring->user_id, $message, NotificationType::ALERT);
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
    private function prepare(array $data, bool $isUpdate): array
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
            'next_process_at' => $this->computeNextProcessAt($data, $scheduleConfig, $isUpdate),
        ];
    }

    /**
     * The first run on or after the start date. An edit never schedules into the
     * past, so changing an expense that has already started does not backfill.
     */
    private function computeNextProcessAt(array $data, array $schedule, bool $isUpdate): Carbon
    {
        $after = Carbon::parse($data['start_date'])->subSecond();

        if ($isUpdate && $after->lessThan(Carbon::now())) {
            $after = Carbon::now();
        }

        return ExpenseHelper::firstOccurrenceAfter(
            ExpenseFrequency::from($data['frequency']),
            Carbon::parse($data['start_date'])->toDateTimeString(),
            $schedule,
            $after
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
