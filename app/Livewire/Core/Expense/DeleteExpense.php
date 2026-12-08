<?php

namespace App\Livewire\Core\Expense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\ExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The delete expense confirmation modal.
 */
class DeleteExpense extends Component
{
    use HandlesServiceResponse;

    public $expenseId;
    public $showDeleteModal = false;

    protected ExpenseServiceInterface $expenseService;

    public function boot(ExpenseServiceInterface $expenseService): void
    {
        $this->expenseService = $expenseService;
    }

    #[On(AppEventListener::CONFIRM_DELETE_EXPENSE)]
    public function confirm($expenseId): void
    {
        $this->expenseId = $expenseId;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $result = $this->expenseService->delete(Auth::id(), (int)$this->expenseId);

        $this->showDeleteModal = false;
        $this->expenseId = null;

        if ($this->toastResponse($result)) {
            $this->dispatch(AppEventListener::EXPENSE_DELETED);
        }
    }

    public function render()
    {
        return view('livewire.core.expense.delete-expense');
    }
}
