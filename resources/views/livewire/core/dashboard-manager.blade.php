@php
    $change = $lastMonthTotal > 0 ? (($monthlyTotal - $lastMonthTotal) / $lastMonthTotal) * 100 : null;
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card :label="'This month (' . $currentMonth . ')'" :value="money($monthlyTotal)" icon="fa-calendar-alt" color="orange">
            <x-slot:hint>
                @if($change === null)
                    No spending last month
                @else
                    {{-- Spending more is shown in red, spending less in green --}}
                    <span @class(['font-medium', 'text-red-600 dark:text-red-400' => $change > 0, 'text-green-600 dark:text-green-400' => $change <= 0])>
                        <i class="fas {{ $change > 0 ? 'fa-arrow-up' : 'fa-arrow-down' }}" aria-hidden="true"></i>
                        {{ number_format(abs($change), 0) }}%
                    </span>
                    <span class="sr-only">{{ $change > 0 ? 'more' : 'less' }}</span>
                    vs last month
                @endif
            </x-slot:hint>
        </x-stat-card>

        <x-stat-card label="Top category" icon="fa-chart-pie" color="blue"
                     :value="$topCategory ? ucfirst($topCategory->value) : 'None yet'"
                     :hint="$topCategory ? money($topCategoryTotal) . ' all time' : null"/>

        <x-stat-card label="This year" :value="money($yearlyTotal)" icon="fa-calendar" color="green"/>

        <x-stat-card label="All time" :value="money($totalExpenses)" icon="fa-wallet" color="red"/>
    </div>

    <x-card :padding="false">
        <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 sm:px-5 dark:border-gray-700">
            <h2 class="font-semibold">Recent expenses</h2>
            <x-link href="{{ route('expense.manage') }}" class="text-sm">View all</x-link>
        </div>
        @if(collect($expenses)->isNotEmpty())
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($expenses as $expense)
                    <li wire:key="recent-{{ $expense->id }}" class="flex items-center justify-between gap-4 px-4 py-3 sm:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-status-dot :color="get_category_color($expense->category)[1]"/>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $expense->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ ucfirst($expense->category->value) }} · {{ $expense->formatted_date }}
                                </p>
                            </div>
                        </div>
                        <x-money :amount="$expense->amount" class="shrink-0 text-sm font-semibold"/>
                    </li>
                @endforeach
            </ul>
        @else
            <x-empty-state icon="fa-receipt" title="No expenses yet" description="Your latest expenses will show up here." class="m-4">
                <x-button :href="route('expense.manage')" icon="fa-plus">Add an expense</x-button>
            </x-empty-state>
        @endif
    </x-card>
</div>
