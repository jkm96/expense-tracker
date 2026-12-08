<?php

namespace App\Livewire\Core\RecurringExpense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\RecurringExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The stop/resume recurring expense confirmation modal.
 */
class ToggleRecurringExpense extends Component
{
    use HandlesServiceResponse;

    public $showToggleModal = false;
    public $selectedExpense;

    protected RecurringExpenseServiceInterface $recurringExpenseService;

    public function boot(RecurringExpenseServiceInterface $recurringExpenseService): void
    {
        $this->recurringExpenseService = $recurringExpenseService;
    }

    #[On(AppEventListener::CONFIRM_TOGGLE_RECURRING)]
    public function confirm($recurringExpenseId): void
    {
        $result = $this->recurringExpenseService->find(Auth::id(), (int)$recurringExpenseId);
        if (!$this->toastOnFailure($result)) {
            return;
        }

        $this->selectedExpense = $result->data;
        $this->showToggleModal = true;
    }

    public function toggle(): void
    {
        $result = $this->recurringExpenseService->toggleActive(Auth::id(), (int)$this->selectedExpense?->id);

        $this->showToggleModal = false;
        $this->selectedExpense = null;

        if ($this->toastResponse($result)) {
            $this->dispatch(AppEventListener::RECURRING_SAVED);
        }
    }

    public function render()
    {
        return view('livewire.core.recurring-expense.toggle-recurring-expense');
    }
}
