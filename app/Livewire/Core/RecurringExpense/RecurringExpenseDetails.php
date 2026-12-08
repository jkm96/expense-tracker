<?php

namespace App\Livewire\Core\RecurringExpense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\RecurringExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The recurring expense details modal, generated expenses included.
 */
class RecurringExpenseDetails extends Component
{
    use HandlesServiceResponse;

    public $showDetailsModal = false;
    public $selectedExpense;

    protected RecurringExpenseServiceInterface $recurringExpenseService;

    public function boot(RecurringExpenseServiceInterface $recurringExpenseService): void
    {
        $this->recurringExpenseService = $recurringExpenseService;
    }

    #[On(AppEventListener::SHOW_RECURRING_DETAILS)]
    public function show($recurringExpenseId = null): void
    {
        if (empty($recurringExpenseId)) {
            return;
        }

        $result = $this->recurringExpenseService->find(Auth::id(), (int)$recurringExpenseId);
        if (!$this->toastOnFailure($result)) {
            $this->close();
            return;
        }

        $this->selectedExpense = $result->data;
        $this->showDetailsModal = true;
        $this->dispatchModalState($recurringExpenseId);
    }

    public function close(): void
    {
        $this->showDetailsModal = false;
        $this->selectedExpense = null;
        $this->dispatchModalState(null);
    }

    private function dispatchModalState($recurringExpenseId): void
    {
        $this->dispatch(AppEventListener::VIEW_RECURRING_MODAL, details: [
            'showModal' => $this->showDetailsModal,
            'recurringExpenseId' => $recurringExpenseId,
        ]);
    }

    public function render()
    {
        return view('livewire.core.recurring-expense.recurring-expense-details');
    }
}
