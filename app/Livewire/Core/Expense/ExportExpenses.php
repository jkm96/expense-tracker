<?php

namespace App\Livewire\Core\Expense;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Export\ExportServiceInterface;
use App\Utils\Constants\AppEventListener;
use App\Utils\Enums\ExpenseCategory;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The export expenses modal.
 */
class ExportExpenses extends Component
{
    use HandlesServiceResponse;

    public $showExportModal = false;
    public $startDate, $endDate, $category;
    public $categories = [];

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
    }

    #[On(AppEventListener::OPEN_EXPENSE_EXPORT)]
    public function toggleExportModal(): void
    {
        $this->showExportModal = !$this->showExportModal;
    }

    public function export()
    {
        $this->validate([
            'startDate' => 'required',
            'endDate' => 'required',
            'category' => 'required',
        ]);

        $result = $this->exportService->expenses(Auth::id(), $this->startDate, $this->endDate, $this->category);
        if (!$this->toastResponse($result)) {
            return null;
        }

        return $result->data;
    }

    public function render()
    {
        return view('livewire.core.expense.export-expenses');
    }
}
