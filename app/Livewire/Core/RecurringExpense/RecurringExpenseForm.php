<?php

namespace App\Livewire\Core\RecurringExpense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Expense\RecurringExpenseServiceInterface;
use App\Utils\Constants\AppEventListener;
use App\Utils\Constants\WeekDays;
use App\Utils\Enums\ExpenseCategory;
use App\Utils\Enums\ExpenseFrequency;
use App\Utils\Validators\ExpenseValidator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The add/edit recurring expense modal, schedule fields included.
 */
class RecurringExpenseForm extends Component
{
    use HandlesServiceResponse;

    public $showForm = false;
    public $recurring_expense_id, $name, $amount, $category, $start_date;
    public $frequency;
    public array $days = [];
    public ?string $dayOfWeek = null;
    public $dayOfMonth = null;
    public $categories = [];
    public $frequencies = [];
    public $daysOfWeek = WeekDays::SHORT_TO_FULL;

    protected RecurringExpenseServiceInterface $recurringExpenseService;

    public function boot(RecurringExpenseServiceInterface $recurringExpenseService): void
    {
        $this->recurringExpenseService = $recurringExpenseService;
    }

    public function mount(): void
    {
        $this->start_date = Carbon::now()->format('Y-m-d\TH:i');
        $this->categories = ExpenseCategory::cases();
        $this->frequencies = ExpenseFrequency::cases();
    }

    #[On(AppEventListener::OPEN_RECURRING_FORM)]
    public function open($recurringExpenseId = null): void
    {
        $this->resetFields();

        if (!empty($recurringExpenseId)) {
            $result = $this->recurringExpenseService->toFormData(Auth::id(), (int)$recurringExpenseId);
            if (!$this->toastOnFailure($result)) {
                return;
            }

            $this->recurring_expense_id = (int)$recurringExpenseId;
            $this->fill($result->data);
        }

        $this->showForm = true;
        $this->dispatchFormState();
    }

    public function save(): void
    {
        $this->validate(
            ExpenseValidator::recurringExpenseRules($this->frequency),
            ExpenseValidator::recurringExpenseMessages()
        );

        $data = [
            'name' => $this->name,
            'amount' => $this->amount,
            'category' => $this->category,
            'start_date' => $this->start_date,
            'frequency' => $this->frequency,
            'days' => $this->days,
            'dayOfWeek' => $this->dayOfWeek,
            'dayOfMonth' => $this->dayOfMonth,
        ];

        $result = $this->recurring_expense_id
            ? $this->recurringExpenseService->update(Auth::id(), (int)$this->recurring_expense_id, $data)
            : $this->recurringExpenseService->create(Auth::id(), $data);

        if (!$this->toastResponse($result)) {
            return;
        }

        if (!$this->recurring_expense_id) {
            $this->dispatch(AppEventListener::NOTIFICATION_SENT);
        }

        $this->dispatch(AppEventListener::RECURRING_SAVED);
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
        $this->dispatch(AppEventListener::RECURRING_FORM, details: [
            'showForm' => $this->showForm,
            'recurringExpenseId' => $this->showForm ? $this->recurring_expense_id : null,
        ]);
    }

    private function resetFields(): void
    {
        $this->resetValidation();
        $this->reset(['recurring_expense_id', 'name', 'amount', 'category', 'frequency', 'days', 'dayOfWeek', 'dayOfMonth']);
        $this->start_date = Carbon::now()->format('Y-m-d\TH:i');
    }

    public function render()
    {
        return view('livewire.core.recurring-expense.recurring-expense-form');
    }
}
