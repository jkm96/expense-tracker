<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat-card :label="'This month (' . $currentMonth . ')'" :value="money($monthlyTotal)" icon="fa-calendar-alt" color="orange"/>

    <x-stat-card label="Top category" icon="fa-chart-pie" color="blue"
                 :value="$topCategory ? ucfirst($topCategory->value) : 'None yet'"
                 :hint="$topCategory ? money($topCategoryTotal) : null"/>

    <x-stat-card label="This year" :value="money($yearlyTotal)" icon="fa-calendar" color="green"/>

    <x-stat-card label="All time" :value="money($totalExpenses)" icon="fa-wallet" color="red"/>
</div>
