<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardServiceInterface;
use App\Support\ServiceResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardServiceInterface $dashboardService)
    {
    }

    public function dashboard()
    {
        return view('core.dashboard-page');
    }

    public function getMonthlyChartData(Request $request): JsonResponse
    {
        return $this->json($this->dashboardService->monthlyChart(
            auth()->id(),
            $request->input('month', Carbon::now()->format('Y-m'))
        ));
    }

    public function getYearlyChartData(Request $request): JsonResponse
    {
        return $this->json($this->dashboardService->yearlyChart(
            auth()->id(),
            $request->input('year', Carbon::now()->year)
        ));
    }

    public function getPieChartData(Request $request): JsonResponse
    {
        return $this->json($this->dashboardService->pieChart(
            auth()->id(),
            $request->input('type', 'monthly'),
            $request->input('month', Carbon::now()->format('Y-m')),
            $request->input('year', Carbon::now()->year)
        ));
    }

    private function json(ServiceResponse $result): JsonResponse
    {
        if ($result->failed()) {
            return response()->json(['message' => $result->message], 500);
        }

        return response()->json($result->data);
    }
}
