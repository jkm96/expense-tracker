<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Core\Expense\DeleteExpense;
use App\Livewire\Core\Expense\ExpenseDetails;
use App\Livewire\Core\Expense\ExpenseForm;
use App\Livewire\Core\Expense\ExpenseList;
use App\Models\Expense;
use App\Models\User;
use App\Utils\Constants\AppEventListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseComponentsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_expense_page_renders_all_components(): void
    {
        $this->get(route('expense.manage'))
            ->assertOk()
            ->assertSeeLivewire(ExpenseList::class)
            ->assertSeeLivewire(ExpenseForm::class)
            ->assertSeeLivewire(ExpenseDetails::class)
            ->assertSeeLivewire(DeleteExpense::class);
    }

    public function test_form_validates_then_saves_and_announces_it(): void
    {
        Livewire::test(ExpenseForm::class)
            ->call('open')
            ->assertSet('showForm', true)
            ->call('save')
            ->assertHasErrors(['name', 'amount', 'category'])
            ->set('name', 'lunch')
            ->set('amount', 300)
            ->set('category', 'food')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched(AppEventListener::EXPENSE_SAVED)
            ->assertDispatched(AppEventListener::NOTIFICATION_SENT)
            ->assertSet('showForm', false);

        $this->assertSame('Lunch', Expense::first()->name);
    }

    public function test_form_opens_prefilled_for_editing(): void
    {
        $expense = Expense::factory()->for($this->user)->create(['name' => 'Taxi', 'category' => 'transport']);

        Livewire::test(ExpenseForm::class)
            ->dispatch(AppEventListener::OPEN_EXPENSE_FORM, expenseId: $expense->id)
            ->assertSet('expense_id', $expense->id)
            ->assertSet('name', 'Taxi')
            ->set('name', 'cab')
            ->call('save')
            ->assertDispatched(AppEventListener::EXPENSE_SAVED)
            ->assertNotDispatched(AppEventListener::NOTIFICATION_SENT);

        $this->assertSame('Cab', $expense->fresh()->name);
    }

    public function test_form_refuses_another_users_expense(): void
    {
        $other = Expense::factory()->create();

        Livewire::test(ExpenseForm::class)
            ->dispatch(AppEventListener::OPEN_EXPENSE_FORM, expenseId: $other->id)
            ->assertSet('showForm', false)
            ->assertDispatched(AppEventListener::GLOBAL_TOAST);
    }

    public function test_list_shows_the_users_expenses(): void
    {
        Expense::factory()->for($this->user)->create(['name' => 'Mine']);
        Expense::factory()->create(['name' => 'Theirs']);

        Livewire::test(ExpenseList::class)
            ->assertSee('Mine')
            ->assertDontSee('Theirs');
    }

    public function test_delete_confirms_then_deletes(): void
    {
        $expense = Expense::factory()->for($this->user)->create();

        Livewire::test(DeleteExpense::class)
            ->dispatch(AppEventListener::CONFIRM_DELETE_EXPENSE, expenseId: $expense->id)
            ->assertSet('showDeleteModal', true)
            ->call('delete')
            ->assertDispatched(AppEventListener::EXPENSE_DELETED)
            ->assertSet('showDeleteModal', false);

        $this->assertNull($expense->fresh());
    }

    public function test_details_modal_shows_the_expense(): void
    {
        $expense = Expense::factory()->for($this->user)->create(['name' => 'Books']);

        Livewire::test(ExpenseDetails::class)
            ->dispatch(AppEventListener::SHOW_EXPENSE_DETAILS, expenseId: $expense->id)
            ->assertSet('showDetailsModal', true)
            ->assertSee('Books')
            ->call('close')
            ->assertSet('showDetailsModal', false);
    }

    public function test_filter_and_search_replace_the_shown_expenses(): void
    {
        Expense::factory()->for($this->user)->create(['name' => 'Bus', 'category' => 'transport']);
        Expense::factory()->for($this->user)->create(['name' => 'Lunch', 'category' => 'food']);

        Livewire::test(ExpenseList::class)
            ->assertSee('Bus')->assertSee('Lunch')
            ->set('filter', 'transport')
            ->assertSee('Bus')->assertDontSee('Lunch')
            ->set('filter', 'all')
            ->set('search', 'Lun')
            ->assertSee('Lunch')->assertDontSee('Bus');
    }
}
