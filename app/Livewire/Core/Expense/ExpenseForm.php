<?php

namespace App\Livewire\Core\Expense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\ExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use App\Utils\Enums\ExpenseCategory;
use App\Utils\Validators\ExpenseValidator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The add/edit expense modal.
 */
class ExpenseForm extends Component
{
    use HandlesServiceResponse;

    public $expense_id, $name, $amount, $date, $category, $notes;
    public $showForm = false;
    public $categories = [];

    protected ExpenseServiceInterface $expenseService;

    public function boot(ExpenseServiceInterface $expenseService): void
    {
        $this->expenseService = $expenseService;
    }

    public function mount(): void
    {
        $this->categories = ExpenseCategory::cases();
        $this->date = Carbon::now()->format('Y-m-d');
    }

    #[On(AppEventListener::OPEN_EXPENSE_FORM)]
    public function open($expenseId = null): void
    {
        $this->resetFields();

        if (!empty($expenseId)) {
            $result = $this->expenseService->find(Auth::id(), (int)$expenseId);
            if (!$this->toastOnFailure($result)) {
                return;
            }

            $expense = $result->data;
            $this->expense_id = $expense->id;
            $this->name = $expense->name;
            $this->amount = $expense->amount;
            $this->date = Carbon::parse($expense->date)->format('Y-m-d');
            $this->category = $expense->category->value;
            $this->notes = $expense->notes;
        }

        $this->showForm = true;
        $this->dispatchFormState();
    }

    public function save(): void
    {
        $this->validate(ExpenseValidator::expenseRules(), ExpenseValidator::expenseMessages());

        $data = [
            'name' => $this->name,
            'amount' => $this->amount,
            'date' => $this->date,
            'category' => $this->category,
            'notes' => $this->notes,
        ];

        $result = $this->expense_id
            ? $this->expenseService->update(Auth::id(), (int)$this->expense_id, $data)
            : $this->expenseService->create(Auth::id(), $data);

        if (!$this->toastResponse($result)) {
            return;
        }

        if (!$this->expense_id) {
            $this->dispatch(AppEventListener::NOTIFICATION_SENT);
        }

        $this->dispatch(AppEventListener::EXPENSE_SAVED);
        $this->close();
    }

    public function close(): void
    {
        $this->showForm = false;
        $this->dispatchFormState();
        $this->resetFields();
    }

    private function dispatchFormState(): void
    {
        $this->dispatch(AppEventListener::EXPENSE_FORM, details: [
            'showForm' => $this->showForm,
            'expenseId' => $this->showForm ? $this->expense_id : null,
        ]);
    }

    private function resetFields(): void
    {
        $this->resetValidation();
        $this->reset(['name', 'amount', 'category', 'notes', 'expense_id']);
        $this->date = Carbon::now()->format('Y-m-d');
    }

    public function render()
    {
        return view('livewire.core.expense.expense-form');
    }
}
