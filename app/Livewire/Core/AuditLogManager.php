<?php

namespace App\Livewire\Core;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Audit\AuditLogServiceInterface;
use App\Utils\Enums\AuditAction;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AuditLogManager extends Component
{
    use WithPagination, HandlesServiceResponse;

    public $search = '';
    public $actionFilter = 'all';
    public $perPage = 10;
    public $auditActions = [];
    protected $queryString = ['search', 'actionFilter', 'perPage'];
    public $expandedLogs = [];
    public $filteredChanges = null;

    protected AuditLogServiceInterface $auditLogService;

    public function boot(AuditLogServiceInterface $auditLogService): void
    {
        $this->auditLogService = $auditLogService;
    }

    public function mount(): void
    {
        $this->auditActions = AuditAction::cases();
    }

    public function toggleLog($logId): void
    {
        $this->expandedLogs[$logId] = !($this->expandedLogs[$logId] ?? false);

        if (!$this->expandedLogs[$logId]) {
            unset($this->filteredChanges[$logId]);
            return;
        }

        $result = $this->auditLogService->getFilteredChanges(Auth::id(), (int)$logId);
        if (!$this->toastOnFailure($result)) {
            $this->expandedLogs[$logId] = false;
            return;
        }

        $this->filteredChanges[$logId] = $result->data;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $result = $this->auditLogService->getUserAuditLogs(Auth::id(), [
            'search' => $this->search,
            'action' => $this->actionFilter,
            'per_page' => $this->perPage,
        ]);

        $this->toastOnFailure($result);

        return view('livewire.core.audit-log-manager', [
            'auditLogs' => $result->data ?? new LengthAwarePaginator([], 0, $this->perPage),
        ]);
    }
}
