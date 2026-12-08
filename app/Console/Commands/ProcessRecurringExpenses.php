<?php

namespace App\Console\Commands;

use App\Services\Expense\RecurringExpenseServiceInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessRecurringExpenses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:process-recurring-expenses';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Handle recurring expenses and generate expense records.';

    /**
     * Execute the console command.
     */
    public function handle(RecurringExpenseServiceInterface $recurringExpenseService): int
    {
        $logger = Log::channel('commandlog');
        $logger->info('Started processing recurring expenses!');

        $result = $recurringExpenseService->processDue();

        if ($result->failed()) {
            $logger->error($result->message);
            $this->error($result->message);
            return self::FAILURE;
        }

        $summary = sprintf(
            'Finished processing recurring expenses! processed: %d, skipped: %d, failed: %d',
            $result->meta['processed'] ?? 0,
            $result->meta['skipped'] ?? 0,
            $result->meta['failed'] ?? 0
        );
        $logger->info($summary);
        $this->info($summary);

        return self::SUCCESS;
    }
}
