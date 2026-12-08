<?php

namespace App\Services\Dashboard;

use App\Models\Expense;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\ExpenseCategory;
use Carbon\Carbon;
use Illuminate\Support\Str;

class DashboardService extends BaseService implements DashboardServiceInterface
{
    public function getDashboardData(int $userId): ServiceResponse
    {
        return $this->execute(function () use ($userId) {
            $now = Carbon::now();

            $totalExpenses = Expense::where('user_id', $userId)
                ->sum('amount');

            $monthlyTotal = Expense::where('user_id', $userId)
                ->whereYear('date', $now->year)
                ->whereMonth('date', $now->month)
                ->sum('amount');

            $lastMonth = $now->copy()->startOfMonth()->subMonth();
            $lastMonthTotal = Expense::where('user_id', $userId)
                ->whereYear('date', $lastMonth->year)
                ->whereMonth('date', $lastMonth->month)
                ->sum('amount');

            $yearlyTotal = Expense::where('user_id', $userId)
                ->whereYear('date', $now->year)
                ->sum('amount');

            $topCategoryData = Expense::where('user_id', $userId)
                ->selectRaw('category, SUM(amount) as total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->first();

            $expenses = Expense::where('user_id', $userId)
                ->orderBy('date', 'desc')
                ->take(5)
                ->get();

            return [
                'totalExpenses' => $totalExpenses,
                'monthlyTotal' => $monthlyTotal,
                'lastMonthTotal' => $lastMonthTotal,
                'currentMonth' => $now->format('F'),
                'yearlyTotal' => $yearlyTotal,
                'topCategory' => $topCategoryData->category ?? null,
                'topCategoryTotal' => $topCategoryData->total ?? 0,
                'expenses' => $expenses,
            ];
        }, 'Unable to load dashboard data.', ['user_id' => $userId]);
    }

    public function monthlyChart(int $userId, string $month): ServiceResponse
    {
        return $this->execute(function () use ($userId, $month) {
            $categories = ExpenseCategory::values();
            $weeklyExpenses = [];

            // Weeks are 7-day ranges starting from the 1st of the month: W01 (1-7), W02 (8-14) ...
            $startOfMonth = Carbon::parse($month)->startOfMonth();
            $endOfMonth = Carbon::parse($month)->endOfMonth();
            $currentWeekStart = $startOfMonth->copy();
            $weekNumber = 1;

            while ($currentWeekStart->lte($endOfMonth)) {
                $weekEnd = $currentWeekStart->copy()->addDays(6);
                if ($weekEnd->gt($endOfMonth)) {
                    $weekEnd = $endOfMonth; // The last week does not pass the month end
                }

                $weekKey = "W" . str_pad($weekNumber, 2, '0', STR_PAD_LEFT);
                $weeklyExpenses[$weekKey] = [
                    'label' => $weekKey . " (" . $currentWeekStart->format('j') . "-" . $weekEnd->format('j') . ")",
                    'data' => array_fill_keys($categories, 0),
                ];

                $currentWeekStart = $weekEnd->copy()->addDay();
                $weekNumber++;
            }

            $expenses = Expense::where('user_id', $userId)
                ->whereMonth('date', Carbon::parse($month)->month)
                ->whereYear('date', Carbon::parse($month)->year)
                ->orderBy('date', 'asc')
                ->get();

            foreach ($expenses as $expense) {
                $weekNumber = ceil(Carbon::parse($expense->date)->day / 7);
                $weekKey = "W" . str_pad($weekNumber, 2, '0', STR_PAD_LEFT);

                if (isset($weeklyExpenses[$weekKey])) {
                    $weeklyExpenses[$weekKey]['data'][$expense->category->value] += $expense->amount;
                }
            }

            $chartLabels = [];
            $chartSeries = array_fill_keys($categories, []);

            foreach ($weeklyExpenses as $data) {
                $chartLabels[] = $data['label'];

                foreach ($categories as $category) {
                    $chartSeries[$category][] = $data['data'][$category] ?? 0;
                }
            }

            return [
                'labels' => $chartLabels,
                'series' => array_map(fn ($category) => [
                    'name' => ucfirst($category),
                    'data' => array_pad($chartSeries[$category], count($chartLabels), 0),
                ], $categories),
            ];
        }, 'Unable to load monthly chart data.', ['user_id' => $userId, 'month' => $month]);
    }

    public function yearlyChart(int $userId, int|string $year): ServiceResponse
    {
        return $this->execute(function () use ($userId, $year) {
            $categories = ExpenseCategory::values();
            $monthlyExpenses = [];

            for ($i = 1; $i <= 12; $i++) {
                $monthKey = Carbon::create($year, $i, 1)->format('Y-m');
                $monthlyExpenses[$monthKey] = array_fill_keys($categories, 0);
            }

            $expenses = Expense::where('user_id', $userId)
                ->whereYear('date', $year)
                ->orderBy('date', 'asc')
                ->get();

            foreach ($expenses as $expense) {
                $monthKey = Carbon::parse($expense->date)->format('Y-m');
                $monthlyExpenses[$monthKey][$expense->category->value] += $expense->amount;
            }

            $chartLabels = [];
            $chartSeries = array_fill_keys($categories, []);

            foreach ($monthlyExpenses as $month => $categoryData) {
                $chartLabels[] = Carbon::createFromFormat('Y-m', $month)->format('F');
                foreach ($categories as $category) {
                    $chartSeries[$category][] = $categoryData[$category] ?? 0;
                }
            }

            return [
                'labels' => $chartLabels,
                'series' => array_map(fn ($category) => [
                    'name' => ucfirst($category),
                    'data' => $chartSeries[$category],
                ], $categories),
            ];
        }, 'Unable to load yearly chart data.', ['user_id' => $userId, 'year' => $year]);
    }

    public function pieChart(int $userId, string $type, string $month, int|string $year): ServiceResponse
    {
        return $this->execute(function () use ($userId, $type, $month, $year) {
            $categories = ExpenseCategory::values();

            $query = Expense::where('user_id', $userId);
            if ($type === 'monthly') {
                $query->whereMonth('date', Carbon::parse($month)->month)
                    ->whereYear('date', Carbon::parse($month)->year);
            } else {
                $query->whereYear('date', $year);
            }

            $categoryExpenses = $query->groupBy('category')
                ->selectRaw('category, SUM(amount) as total')
                ->get()
                ->mapWithKeys(fn ($item) => [
                    $item->category instanceof ExpenseCategory ? $item->category->value : (string)$item->category => $item->total,
                ]);

            return [
                'pieLabels' => array_map(fn ($category) => Str::ucfirst($category), $categories),
                'pieData' => array_map(fn ($category) => $categoryExpenses[$category] ?? 0, $categories),
            ];
        }, 'Unable to load pie chart data.', ['user_id' => $userId, 'type' => $type]);
    }
}
