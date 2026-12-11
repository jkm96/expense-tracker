<?php

namespace Tests\Feature\Services;

use App\Models\Expense;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Services\Expense\RecurringExpenseServiceInterface;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecurringExpenseServiceTest extends TestCase
{
    use RefreshDatabase;

    private RecurringExpenseServiceInterface $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-08 09:00:00'); // a Tuesday
        $this->service = app(RecurringExpenseServiceInterface::class);
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function dailyData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'coffee',
            'amount' => 200,
            'category' => 'food',
            'start_date' => '2026-12-09 08:00:00', // Wednesday
            'frequency' => 'daily',
            'days' => ['wed', 'fri'],
            'dayOfWeek' => null,
            'dayOfMonth' => null,
        ], $overrides);
    }

    public function test_create_builds_the_schedule_and_starts_on_a_future_execution_day(): void
    {
        $result = $this->service->create($this->user->id, $this->dailyData());

        $this->assertTrue($result->succeeded());
        $recurring = $result->data->fresh();
        $this->assertSame('Coffee', $recurring->name);
        $this->assertTrue($recurring->is_active);
        $this->assertSame('2026-12-09 08:00:00', $recurring->next_process_at->toDateTimeString());
        $this->assertSame(['Wednesday', 'Friday'], $recurring->schedule()['days']);
        $this->assertSame(1, $this->user->notifications()->count());
    }

    public function test_to_form_data_maps_the_schedule_back_to_form_fields(): void
    {
        $created = $this->service->create($this->user->id, $this->dailyData())->data;

        $form = $this->service->toFormData($this->user->id, $created->id);

        $this->assertTrue($form->succeeded());
        $this->assertSame('daily', $form->data['frequency']);
        $this->assertSame(['wed', 'fri'], $form->data['days']);
    }

    public function test_weekly_schedule_round_trips(): void
    {
        $created = $this->service->create($this->user->id, $this->dailyData([
            'frequency' => 'weekly', 'days' => [], 'dayOfWeek' => 'friday',
        ]))->data;

        $form = $this->service->toFormData($this->user->id, $created->id);
        $this->assertSame('friday', $form->data['dayOfWeek']);
    }

    public function test_another_users_recurring_expense_cannot_be_read_or_changed(): void
    {
        $other = User::factory()->create();
        $theirs = $this->service->create($other->id, $this->dailyData())->data;

        $this->assertTrue($this->service->find($this->user->id, $theirs->id)->failed());
        $this->assertTrue($this->service->toggleActive($this->user->id, $theirs->id)->failed());
        $this->assertTrue($this->service->update($this->user->id, $theirs->id, $this->dailyData())->failed());
        $this->assertTrue($this->service->delete($this->user->id, $theirs->id)->failed());
        $this->assertNotNull($theirs->fresh());
    }

    public function test_toggle_active_reports_the_new_status(): void
    {
        $created = $this->service->create($this->user->id, $this->dailyData())->data;

        $stopped = $this->service->toggleActive($this->user->id, $created->id);
        $this->assertSame('Recurring expense has been stopped.', $stopped->message);
        $this->assertFalse($created->fresh()->is_active);

        $resumed = $this->service->toggleActive($this->user->id, $created->id);
        $this->assertSame('Recurring expense has been resumed.', $resumed->message);
    }

    public function test_list_filters_by_category_and_frequency(): void
    {
        $this->service->create($this->user->id, $this->dailyData());
        $this->service->create($this->user->id, $this->dailyData([
            'name' => 'gym', 'category' => 'lifestyle', 'frequency' => 'weekly', 'days' => [], 'dayOfWeek' => 'monday',
        ]));

        $this->assertCount(2, $this->service->listForUser($this->user->id)->data);
        $this->assertSame(['Gym'], $this->service->listForUser($this->user->id, 'lifestyle')->data->pluck('name')->all());
        $this->assertSame(['Coffee'], $this->service->listForUser($this->user->id, 'all', 'daily')->data->pluck('name')->all());
    }

    public function test_list_searches_by_name(): void
    {
        $this->service->create($this->user->id, $this->dailyData());
        $this->service->create($this->user->id, $this->dailyData([
            'name' => 'gym', 'category' => 'lifestyle', 'frequency' => 'weekly', 'days' => [], 'dayOfWeek' => 'monday',
        ]));

        $this->assertSame(['Gym'], $this->service->listForUser($this->user->id, 'all', 'all', 'gy')->data->pluck('name')->all());
    }

    public function test_process_due_generates_todays_expense_once_and_schedules_the_next_run(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData())->data;
        Carbon::setTestNow('2026-12-09 08:01:00');

        $first = $this->service->processDue();

        $this->assertTrue($first->succeeded());
        $this->assertSame(['processed' => 1, 'skipped' => 0, 'failed' => 0], $first->meta);
        $this->assertSame(1, Expense::where('recurring_expense_id', $recurring->id)->count());

        $recurring->refresh();
        $this->assertSame('2026-12-09 08:01:00', $recurring->last_processed_at->toDateTimeString());
        $this->assertSame('2026-12-11 08:00:00', $recurring->next_process_at->toDateTimeString()); // Friday

        // Already processed: nothing is due any more
        $second = $this->service->processDue();
        $this->assertSame(['processed' => 0, 'skipped' => 0, 'failed' => 0], $second->meta);
        $this->assertSame(1, Expense::where('recurring_expense_id', $recurring->id)->count());
    }

    private function expenseDates(int $recurringId): array
    {
        return Expense::where('recurring_expense_id', $recurringId)->orderBy('date')->get()
            ->map(fn ($expense) => Carbon::parse($expense->date)->toDateString())->all();
    }

    public function test_process_due_backfills_every_missed_occurrence(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData([
            'start_date' => '2026-12-08 08:00:00', // Tuesday, an hour ago
            'days' => ['sun', 'mon', 'tue', 'wed', 'thur', 'fri', 'sat'],
        ]))->data;
        $this->assertSame('2026-12-08 08:00:00', $recurring->fresh()->next_process_at->toDateTimeString());

        // The scheduler was down until Friday morning
        Carbon::setTestNow('2026-12-11 09:00:00');
        $result = $this->service->processDue();

        $this->assertSame(['processed' => 4, 'skipped' => 0, 'failed' => 0], $result->meta);
        $this->assertSame(['2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11'], $this->expenseDates($recurring->id));
        $this->assertSame('2026-12-12 08:00:00', $recurring->fresh()->next_process_at->toDateTimeString());
        // One notification for creating it, one for the whole backfill
        $this->assertSame(2, $this->user->notifications()->count());
        $this->assertStringContainsString('4 missed occurrences', $this->user->notifications()->latest()->first()->data['message']);
    }

    public function test_a_late_weekly_run_keeps_its_weekday(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData([
            'start_date' => '2026-12-14 08:00:00', // Monday
            'frequency' => 'weekly', 'days' => [], 'dayOfWeek' => 'monday',
        ]))->data;

        Carbon::setTestNow('2026-12-16 10:00:00'); // processed two days late, on Wednesday
        $this->service->processDue();

        $this->assertSame(['2026-12-14'], $this->expenseDates($recurring->id));
        $this->assertSame('2026-12-21 08:00:00', $recurring->fresh()->next_process_at->toDateTimeString());
    }

    public function test_an_existing_expense_for_the_date_still_moves_the_schedule_on(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData())->data;
        Expense::create([
            'user_id' => $this->user->id,
            'recurring_expense_id' => $recurring->id,
            'name' => 'Renamed Coffee',
            'amount' => 200,
            'category' => 'food',
            'notes' => 'generated earlier',
            'date' => '2026-12-09',
        ]);

        Carbon::setTestNow('2026-12-09 08:01:00');
        $result = $this->service->processDue();

        $this->assertSame(['processed' => 0, 'skipped' => 1, 'failed' => 0], $result->meta);
        $this->assertSame(['2026-12-09'], $this->expenseDates($recurring->id));
        $this->assertSame('2026-12-11 08:00:00', $recurring->fresh()->next_process_at->toDateTimeString());
    }

    public function test_resuming_does_not_backfill_the_paused_period(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData())->data; // Wed and Fri, 08:00
        $this->service->toggleActive($this->user->id, $recurring->id);

        Carbon::setTestNow('2026-12-16 09:00:00'); // Wednesday, after today's run time
        $this->service->toggleActive($this->user->id, $recurring->id);

        $recurring->refresh();
        $this->assertTrue($recurring->is_active);
        $this->assertSame('2026-12-18 08:00:00', $recurring->next_process_at->toDateTimeString());
        $this->assertSame(0, $this->service->processDue()->meta['processed']);
        $this->assertSame([], $this->expenseDates($recurring->id));
    }

    public function test_resuming_before_the_start_date_keeps_the_first_run(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData())->data; // starts Wed 08:00
        $this->service->toggleActive($this->user->id, $recurring->id);
        $this->service->toggleActive($this->user->id, $recurring->id);

        $this->assertSame('2026-12-09 08:00:00', $recurring->fresh()->next_process_at->toDateTimeString());
    }

    public function test_editing_a_started_expense_schedules_from_now_without_backfilling(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData())->data;

        Carbon::setTestNow('2026-12-20 12:00:00'); // Sunday, the start date is long past
        $result = $this->service->update($this->user->id, $recurring->id, $this->dailyData(['amount' => 300]));

        $this->assertTrue($result->succeeded());
        $recurring->refresh();
        $this->assertEquals(300, $recurring->amount);
        $this->assertSame('2026-12-23 08:00:00', $recurring->next_process_at->toDateTimeString()); // Wednesday
        $this->assertSame(0, $this->service->processDue()->meta['processed']);
    }

    public function test_process_due_skips_inactive_expenses(): void
    {
        $recurring = $this->service->create($this->user->id, $this->dailyData())->data;
        RecurringExpense::whereKey($recurring->id)->update(['is_active' => false]);
        Carbon::setTestNow('2026-12-09 08:01:00');

        $this->assertSame(0, $this->service->processDue()->meta['processed']);
    }

    public function test_monthly_keeps_the_day_of_the_picked_date(): void
    {
        $result = $this->service->create($this->user->id, $this->dailyData([
            'name' => 'rent', 'frequency' => 'monthly', 'days' => [], 'dayOfMonth' => '2026-12-20T10:00',
        ]));

        $this->assertTrue($result->succeeded());
        $recurring = $result->data->fresh();
        $this->assertSame(20, $recurring->schedule()['day_of_month']);
        $this->assertSame('Day 20 of every month', $recurring->execution_days);
        // Starts 2026-12-09, which is not the 20th: the first run is the 20th at the start time
        $this->assertSame('2026-12-20 08:00:00', $recurring->next_process_at->toDateTimeString());

        $form = $this->service->toFormData($this->user->id, $recurring->id);
        $this->assertSame('2026-12-20T08:00', $form->data['dayOfMonth']);
    }

    public function test_a_future_weekly_start_waits_for_the_chosen_weekday(): void
    {
        // Starts Wednesday 2026-12-09, runs on Fridays
        $result = $this->service->create($this->user->id, $this->dailyData([
            'frequency' => 'weekly', 'days' => [], 'dayOfWeek' => 'friday',
        ]));

        $this->assertSame('2026-12-11 08:00:00', $result->data->fresh()->next_process_at->toDateTimeString());
    }

    private function insertLegacyRow(array $schedule): int
    {
        return DB::table('recurring_expenses')->insertGetId([
            'user_id' => $this->user->id,
            'name' => 'Legacy',
            'amount' => 100,
            'category' => 'food',
            'start_date' => '2026-12-09 08:00:00',
            'frequency' => 'daily',
            'is_active' => true,
            // The old code json_encode()d on top of the array cast
            'schedule_config' => json_encode(json_encode($schedule)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_legacy_double_encoded_schedules_are_still_read(): void
    {
        $id = $this->insertLegacyRow(['days' => ['Wednesday'], 'day_of_week' => null, 'day_of_month' => null]);

        $recurring = RecurringExpense::findOrFail($id);
        $this->assertSame(['Wednesday'], $recurring->schedule()['days']);
        $this->assertSame('Wednesday', $recurring->execution_days);
        $this->assertSame(['wed'], $this->service->toFormData($this->user->id, $id)->data['days']);
    }

    public function test_migration_normalizes_legacy_schedules(): void
    {
        $id = $this->insertLegacyRow(['days' => ['Friday'], 'day_of_week' => null, 'day_of_month' => null]);
        $current = $this->service->create($this->user->id, $this->dailyData())->data;

        (require base_path('database/migrations/2026_12_08_000000_normalize_recurring_expense_schedule_config.php'))->up();

        $legacyRaw = DB::table('recurring_expenses')->where('id', $id)->value('schedule_config');
        $this->assertSame(['Friday'], json_decode($legacyRaw, true)['days']);
        $this->assertSame(['Wednesday', 'Friday'], $current->fresh()->schedule()['days']);
    }
}
