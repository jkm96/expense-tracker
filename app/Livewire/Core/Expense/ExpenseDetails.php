<?php

namespace App\Livewire\Core\Expense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\ExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The read-only expense details modal.
 */
class ExpenseDetails extends Component
{
    use HandlesServiceResponse;

    public $showDetailsModal = false;
    public $selectedExpense;

    protected ExpenseServiceInterface $expenseService;

    public function boot(ExpenseServiceInterface $expenseService): void
    {
        $this->expenseService = $expenseService;
    }

    #[On(AppEventListener::SHOW_EXPENSE_DETAILS)]
    public function show($expenseId = null): void
    {
        if (empty($expenseId)) {
            return;
        }

        $result = $this->expenseService->find(Auth::id(), (int)$expenseId);
        if (!$this->toastOnFailure($result)) {
            $this->close();
            return;
        }

        $this->selectedExpense = $result->data;
        $this->showDetailsModal = true;
        $this->dispatchModalState($expenseId);
    }

    public function close(): void
    {
        $this->showDetailsModal = false;
        $this->selectedExpense = null;
        $this->dispatchModalState(null);
    }

    private function dispatchModalState($expenseId): void
    {
        $this->dispatch(AppEventListener::VIEW_EXPENSE_MODAL, details: [
            'showModal' => $this->showDetailsModal,
            'expenseId' => $expenseId,
        ]);
    }

    public function render()
    {
        return view('livewire.core.expense.expense-details');
    }
}
