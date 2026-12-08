<?php

namespace App\Livewire\Core\RecurringExpense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Export\ExportServiceInterface;
use App\Utils\Constants\AppEventListener;
use App\Utils\Enums\ExpenseCategory;
use App\Utils\Enums\ExpenseFrequency;
use App\Utils\Validators\ExpenseValidator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The export recurring expenses modal.
 */
class ExportRecurringExpenses extends Component
{
    use HandlesServiceResponse;

    public $showExportModal = false;
    public $startDate, $endDate;
    public $exportFields = ['category' => null, 'frequency' => null];
    public $categories = [];
    public $frequencies = [];

    protected ExportServiceInterface $exportService;

    public function boot(ExportServiceInterface $exportService): void
    {
        $this->exportService = $exportService;
    }

    public function mount(): void
    {
        $this->startDate = now()->startOfMonth()->toDateString();
        $this->endDate = now()->toDateString();
        $this->categories = ExpenseCategory::cases();
        $this->frequencies = ExpenseFrequency::cases();
    }

    #[On(AppEventListener::OPEN_RECURRING_EXPORT)]
    public function toggleExportModal(): void
    {
        $this->showExportModal = !$this->showExportModal;
    }

    public function export()
    {
        $this->validate(ExpenseValidator::exportRules(), ExpenseValidator::exportMessages());

        $result = $this->exportService->recurringExpenses(
            Auth::id(),
            $this->startDate,
            $this->endDate,
            $this->exportFields['category'],
            $this->exportFields['frequency']
        );

        if (!$this->toastResponse($result)) {
            return null;
        }

        return $result->data;
    }

    public function render()
    {
        return view('livewire.core.recurring-expense.export-recurring-expenses');
    }
}
