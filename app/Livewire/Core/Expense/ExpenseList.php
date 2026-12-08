<?php

namespace App\Livewire\Core\Expense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\ExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use App\Utils\Enums\ExpenseCategory;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Lists the user's expenses grouped by year-month, with search, category
 * filter and "load more". Opening the form, details, delete and export
 * modals is delegated to sibling components through events.
 */
class ExpenseList extends Component
{
    use HandlesServiceResponse;

    private const PER_PAGE = 10;

    public $expenses = [];
    public $totals = [];
    public $currentPage = 1;
    public $hasMorePages = true;
    public $totalExpenses = 0;
    public $categories = [];
    public $filter = 'all';
    public $search;
    public $from;
    public $to;
    public $sort = 'newest';
    protected $queryString = [
        'search' => ['except' => ''],
        'filter' => ['except' => 'all'],
        'from' => ['except' => ''],
        'to' => ['except' => ''],
        'sort' => ['except' => 'newest'],
    ];

    protected ExpenseServiceInterface $expenseService;

    public function boot(ExpenseServiceInterface $expenseService): void
    {
        $this->expenseService = $expenseService;
    }

    public function mount(): void
    {
        $this->filter = 'all';
        $this->categories = ExpenseCategory::cases();
        $this->resetAndLoad();
    }

    public function updatedSearch(): void
    {
        $this->resetAndLoad();
    }

    public function updatedFilter(): void
    {
        $this->resetAndLoad();
    }

    public function updated($property): void
    {
        if (in_array($property, ['from', 'to', 'sort'], true)) {
            $this->resetAndLoad();
        }
    }

    public function getHasActiveFiltersProperty(): bool
    {
        return filled($this->search) || $this->filter !== 'all' || filled($this->from) || filled($this->to);
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filter', 'from', 'to', 'sort']);
        $this->resetAndLoad();
    }

    public function loadMore(): void
    {
        $this->currentPage++;
        $this->loadExpenses();
    }

    #[On(AppEventListener::EXPENSE_SAVED)]
    public function onExpenseSaved(): void
    {
        $this->filter = 'all';
        $this->resetAndLoad();
    }

    /**
     * Starts the list again from the first page, so a new search, filter or
     * change replaces what is shown instead of being merged into it.
     */
    #[On(AppEventListener::EXPENSE_DELETED)]
    public function resetAndLoad(): void
    {
        $this->expenses = [];
        $this->totals = [];
        $this->currentPage = 1;
        $this->loadExpenses();
    }

    /** Loads the current page and merges it into the groups already shown ("load more"). */
    public function loadExpenses(): void
    {
        $result = $this->expenseService->loadGroupedPage(Auth::id(), [
            'filter' => $this->filter,
            'search' => $this->search,
            'from' => $this->from ?: null,
            'to' => $this->to ?: null,
            'sort' => $this->sort,
            'current_page' => $this->currentPage,
            'per_page' => self::PER_PAGE,
        ], collect($this->expenses));

        if (!$this->toastOnFailure($result)) {
            return;
        }

        $this->expenses = $result->data['groups'];
        $this->totals = $result->data['totals'];
        $this->totalExpenses = $result->data['total'];
        $this->hasMorePages = $result->data['hasMorePages'];
    }

    public function render()
    {
        return view('livewire.core.expense.expense-list');
    }
}
