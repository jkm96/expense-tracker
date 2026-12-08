<?php

namespace App\Livewire\Core\RecurringExpense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\RecurringExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The delete recurring expense confirmation modal.
 */
class DeleteRecurringExpense extends Component
{
    use HandlesServiceResponse;

    public $showDeleteModal = false;
    public $recurringExpenseId;

    protected RecurringExpenseServiceInterface $recurringExpenseService;

    public function boot(RecurringExpenseServiceInterface $recurringExpenseService): void
    {
        $this->recurringExpenseService = $recurringExpenseService;
    }

    #[On(AppEventListener::CONFIRM_DELETE_RECURRING)]
    public function confirm($recurringExpenseId): void
    {
        $this->recurringExpenseId = $recurringExpenseId;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $result = $this->recurringExpenseService->delete(Auth::id(), (int)$this->recurringExpenseId);

        $this->showDeleteModal = false;
        $this->recurringExpenseId = null;

        if ($this->toastResponse($result)) {
            $this->dispatch(AppEventListener::RECURRING_SAVED);
        }
    }

    public function render()
    {
        return view('livewire.core.recurring-expense.delete-recurring-expense');
    }
}
