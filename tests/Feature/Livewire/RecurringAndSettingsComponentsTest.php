<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Core\RecurringExpense\DeleteRecurringExpense;
use App\Livewire\Core\RecurringExpense\ExportRecurringExpenses;
use App\Livewire\Core\RecurringExpense\RecurringExpenseForm;
use App\Livewire\Core\RecurringExpense\RecurringExpenseList;
use App\Livewire\Core\RecurringExpense\ToggleRecurringExpense;
use App\Livewire\Core\Settings\LogoutOtherDevices;
use App\Models\RecurringExpense;
use App\Models\User;
use App\Utils\Constants\AppEventListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Livewire;
use Tests\TestCase;

class RecurringAndSettingsComponentsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['password' => Hash::make('secret123')]);
        $this->actingAs($this->user);
    }

    private function createRecurring(): RecurringExpense
    {
        Livewire::test(RecurringExpenseForm::class)
            ->call('open')
            ->set('name', 'netflix')
            ->set('amount', 1100)
            ->set('category', 'lifestyle')
            ->set('start_date', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('frequency', 'weekly')
            ->set('dayOfWeek', 'friday')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched(AppEventListener::RECURRING_SAVED);

        return RecurringExpense::firstOrFail();
    }

    public function test_pages_render(): void
    {
        $this->get(route('recurring.expense.manage'))->assertOk()->assertSeeLivewire(RecurringExpenseList::class);
        $this->get(route('settings.manage'))->assertOk()->assertSeeLivewire(LogoutOtherDevices::class);
    }

    public function test_form_creates_then_edits_a_recurring_expense(): void
    {
        $recurring = $this->createRecurring();
        $this->assertSame('Netflix', $recurring->name);

        Livewire::test(RecurringExpenseForm::class)
            ->dispatch(AppEventListener::OPEN_RECURRING_FORM, recurringExpenseId: $recurring->id)
            ->assertSet('recurring_expense_id', $recurring->id)
            ->assertSet('dayOfWeek', 'friday')
            ->set('start_date', now()->addDays(2)->format('Y-m-d\TH:i'))
            ->set('amount', 1200)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(1200, $recurring->fresh()->amount);
        $this->assertSame(1, RecurringExpense::count());
    }

    public function test_form_accepts_its_default_start_date(): void
    {
        $this->travelTo(now()->setTime(10, 15, 40)); // the default is rounded down to 10:15

        Livewire::test(RecurringExpenseForm::class)
            ->call('open')
            ->set('name', 'coffee')
            ->set('amount', 200)
            ->set('category', 'food')
            ->set('frequency', 'daily')
            ->set('days', ['mon', 'tue'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, RecurringExpense::count());
    }

    public function test_form_edits_a_recurring_expense_that_has_already_started(): void
    {
        $recurring = $this->createRecurring();
        $this->travel(10)->days();

        Livewire::test(RecurringExpenseForm::class)
            ->dispatch(AppEventListener::OPEN_RECURRING_FORM, recurringExpenseId: $recurring->id)
            ->set('amount', 1300)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(1300, $recurring->fresh()->amount);
        $this->assertTrue($recurring->fresh()->next_process_at->isFuture());
    }

    public function test_toggle_and_delete(): void
    {
        $recurring = $this->createRecurring();

        Livewire::test(ToggleRecurringExpense::class)
            ->dispatch(AppEventListener::CONFIRM_TOGGLE_RECURRING, recurringExpenseId: $recurring->id)
            ->assertSet('showToggleModal', true)
            ->call('toggle')
            ->assertDispatched(AppEventListener::RECURRING_SAVED);
        $this->assertFalse($recurring->fresh()->is_active);

        Livewire::test(DeleteRecurringExpense::class)
            ->dispatch(AppEventListener::CONFIRM_DELETE_RECURRING, recurringExpenseId: $recurring->id)
            ->call('delete')
            ->assertDispatched(AppEventListener::RECURRING_SAVED);
        $this->assertSame(0, RecurringExpense::count());
    }

    public function test_list_filters(): void
    {
        $this->createRecurring();

        Livewire::test(RecurringExpenseList::class)
            ->assertSee('Netflix')
            ->set('frequencyFilter', 'daily')
            ->assertDontSee('Netflix');
    }

    public function test_logout_other_devices_requires_the_password(): void
    {
        Livewire::test(LogoutOtherDevices::class)
            ->call('confirmLogoutOtherDevices')
            ->assertSet('showLogoutOtherDevicesModal', false)
            ->set('password', 'wrong')
            ->call('confirmLogoutOtherDevices')
            ->assertSet('showLogoutOtherDevicesModal', true)
            ->call('logoutOtherDevices')
            ->assertNotDispatched(AppEventListener::SESSIONS_UPDATED)
            ->set('password', 'secret123')
            ->call('logoutOtherDevices')
            ->assertDispatched(AppEventListener::SESSIONS_UPDATED);
    }

    public function test_recurring_export_validates_the_bound_dates_and_downloads(): void
    {
        Excel::fake();
        Carbon::setTestNow('2026-12-08 09:00:00');

        Livewire::test(ExportRecurringExpenses::class)
            ->set('startDate', '2026-12-10')
            ->set('endDate', '2026-12-01')
            ->call('export')
            ->assertHasErrors(['endDate' => 'after_or_equal'])
            ->set('endDate', '2026-12-31')
            ->call('export')
            ->assertHasNoErrors();

        Excel::assertDownloaded('recurring_expenses_20261208_090000.xlsx');
        Carbon::setTestNow();
    }
}
