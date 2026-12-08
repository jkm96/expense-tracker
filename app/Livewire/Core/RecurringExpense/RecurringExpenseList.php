<?php

namespace App\Livewire\Core\RecurringExpense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\RecurringExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use App\Utils\Enums\ExpenseCategory;
use App\Utils\Enums\ExpenseFrequency;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Lists the user's recurring expenses with category and frequency filters.
 */
class RecurringExpenseList extends Component
{
    use HandlesServiceResponse;

    #[Url]
    public $categoryFilter = 'all';
    #[Url]
    public $frequencyFilter = 'all';
    public $recurringExpenses = [];
    public $categories = [];
    public $frequencies = [];

    protected RecurringExpenseServiceInterface $recurringExpenseService;

    public function boot(RecurringExpenseServiceInterface $recurringExpenseService): void
    {
        $this->recurringExpenseService = $recurringExpenseService;
    }

    public function mount(): void
    {
        $this->categories = ExpenseCategory::cases();
        $this->frequencies = ExpenseFrequency::cases();
        $this->loadRecurringExpenses();
    }

    public function updatedCategoryFilter(): void
    {
        $this->loadRecurringExpenses();
    }

    public function updatedFrequencyFilter(): void
    {
        $this->loadRecurringExpenses();
    }

    public function clearFilters(): void
    {
        $this->reset(['categoryFilter', 'frequencyFilter']);
        $this->loadRecurringExpenses();
    }

    #[On(AppEventListener::RECURRING_SAVED)]
    public function loadRecurringExpenses(): void
    {
        $result = $this->recurringExpenseService->listForUser(
            Auth::id(),
            (string)$this->categoryFilter,
            (string)$this->frequencyFilter
        );

        if ($this->toastOnFailure($result)) {
            $this->recurringExpenses = $result->data;
        }
    }

    public function render()
    {
        return view('livewire.core.recurring-expense.recurring-expense-list');
    }
}
