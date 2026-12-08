<?php

/*
 * Primary navigation for authenticated users. Shared by the desktop navbar
 * and the mobile menu. `active` is a route-name pattern for routeIs().
 */
return [
    ['label' => 'Dashboard', 'route' => 'user.dashboard', 'active' => 'user.dashboard', 'icon' => 'fa-chart-pie'],
    ['label' => 'Expenses', 'route' => 'expense.manage', 'active' => 'expense.*', 'icon' => 'fa-wallet'],
    ['label' => 'Recurring', 'route' => 'recurring.expense.manage', 'active' => 'recurring.*', 'icon' => 'fa-sync-alt'],
    ['label' => 'Settings', 'route' => 'settings.manage', 'active' => 'settings.*', 'icon' => 'fa-cog'],
];
