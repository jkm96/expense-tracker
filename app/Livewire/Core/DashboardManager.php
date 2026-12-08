<?php

namespace App\Livewire\Core;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Dashboard\DashboardServiceInterface;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class DashboardManager extends Component
{
    use HandlesServiceResponse;

    public function render(DashboardServiceInterface $dashboardService)
    {
        $result = $dashboardService->getDashboardData(Auth::id());
        $this->toastOnFailure($result);

        return view('livewire.core.dashboard-manager', $result->data ?? [
            'totalExpenses' => 0,
            'monthlyTotal' => 0,
            'lastMonthTotal' => 0,
            'currentMonth' => now()->format('F'),
            'yearlyTotal' => 0,
            'topCategory' => null,
            'topCategoryTotal' => 0,
            'expenses' => collect(),
        ]);
    }
}
