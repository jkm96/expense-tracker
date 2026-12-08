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

    private const PER_PAGE = 12;

    #[Url]
    public $categoryFilter = 'all';
    #[Url]
    public $frequencyFilter = 'all';
    #[Url(except: '')]
    public $search = '';
    public $visible = self::PER_PAGE;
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

    public function updatedSearch(): void
    {
        $this->loadRecurringExpenses();
    }

    public function loadMore(): void
    {
        $this->visible += self::PER_PAGE;
    }

    public function clearFilters(): void
    {
        $this->reset(['categoryFilter', 'frequencyFilter', 'search']);
        $this->loadRecurringExpenses();
    }

    #[On(AppEventListener::RECURRING_SAVED)]
    public function loadRecurringExpenses(): void
    {
        $result = $this->recurringExpenseService->listForUser(
            Auth::id(),
            (string)$this->categoryFilter,
            (string)$this->frequencyFilter,
            $this->search ?: null
        );

        if ($this->toastOnFailure($result)) {
            $this->recurringExpenses = $result->data;
            $this->visible = self::PER_PAGE;
        }
    }

    public function render()
    {
        return view('livewire.core.recurring-expense.recurring-expense-list');
    }
}
