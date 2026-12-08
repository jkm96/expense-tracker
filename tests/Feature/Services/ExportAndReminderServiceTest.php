<?php

namespace Tests\Feature\Services;

use App\Exports\ExpensesExport;
use App\Exports\RecurringExpensesExport;
use App\Models\Expense;
use App\Models\User;
use App\Services\Export\ExportServiceInterface;
use App\Services\Reminder\ExpenseReminderServiceInterface;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ExportAndReminderServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_expense_export_contains_only_the_given_users_rows(): void
    {
        Excel::fake();
        $user = User::factory()->create();
        Expense::factory()->for($user)->create(['name' => 'Mine', 'date' => '2026-12-02', 'category' => 'food']);
        Expense::factory()->create(['name' => 'Theirs', 'date' => '2026-12-02', 'category' => 'food']);

        // No logged-in user: the export must not depend on Auth
        $result = app(ExportServiceInterface::class)->expenses($user->id, '2026-12-01', '2026-12-31', 'all');

        $this->assertTrue($result->succeeded());
        Excel::assertDownloaded('all_expenses_20261201_to_20261231.xlsx', function (ExpensesExport $export) {
            return $export->collection()->pluck('name')->all() === ['Mine'];
        });
    }

    public function test_recurring_export_uses_the_given_user(): void
    {
        Excel::fake();
        Carbon::setTestNow('2026-12-08 09:00:00');
        $user = User::factory()->create();

        app(ExportServiceInterface::class)->recurringExpenses($user->id, '2026-12-01', '2026-12-31', null, null);

        Excel::assertDownloaded('recurring_expenses_20261208_090000.xlsx', function (RecurringExpensesExport $export) {
            return $export->collection()->isEmpty();
        });
        Carbon::setTestNow();
    }

    public function test_reminder_greets_inactive_users_by_username(): void
    {
        $inactive = User::factory()->create(['username' => 'sleepy']);
        $active = User::factory()->create();
        Expense::factory()->for($active)->create();

        $result = app(ExpenseReminderServiceInterface::class)->notifyInactiveUsers(3);

        $this->assertSame(1, $result->meta['notified']);
        $this->assertStringContainsString('Hello sleepy,', $inactive->notifications()->first()->data['message']);
        $this->assertSame(0, $active->notifications()->count());
    }
}
