<?php

namespace App\Console\Commands;

use App\Services\Reminder\ExpenseReminderServiceInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpenseReminderCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:notify-missing-expenses';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a notification if a user has not added expenses for a few days.';

    /**
     * Execute the console command.
     */
    public function handle(ExpenseReminderServiceInterface $reminderService): int
    {
        $logger = Log::channel('commandlog');
        $logger->info('Started expense check!');

        $result = $reminderService->notifyInactiveUsers(3);

        if ($result->failed()) {
            $logger->error($result->message);
            $this->error($result->message);
            return self::FAILURE;
        }

        $summary = "Expense check completed! notified: " . ($result->meta['notified'] ?? 0);
        $logger->info($summary);
        $this->info($summary);

        return self::SUCCESS;
    }
}
