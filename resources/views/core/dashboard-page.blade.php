@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <x-page-header title="Dashboard" :subtitle="'Welcome back, ' . auth()->user()->username . '.'"/>

        <livewire:core.dashboard-manager/>

        @php
            $fieldClass = \App\View\FormStyles::control() . ' sm:w-auto';
            $chartColors = \App\Utils\Helpers\CategoryHelper::chartColors();
        @endphp

        <div x-data="dashboardCharts({
                routes: {
                    monthly: @js(route('chart.data.monthly')),
                    yearly: @js(route('chart.data.yearly')),
                    pie: @js(route('chart.data.pie')),
                },
                colors: @js($chartColors),
             })">
            <!-- Filters -->
            <form @submit.prevent="apply()"
                  class="mt-6 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                <div class="w-full sm:w-auto">
                    <label for="filterType" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Aggregate</label>
                    <select id="filterType" x-model="filters.type" class="form-select {{ $fieldClass }}">
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>

                <div class="w-full sm:w-auto" x-show="filters.type === 'monthly'">
                    <label for="monthlyFilter" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Month</label>
                    <input type="month" id="monthlyFilter" x-model="filters.month" class="form-input {{ $fieldClass }}">
                </div>

                <div class="w-full sm:w-auto" x-show="filters.type === 'yearly'" x-cloak>
                    <label for="yearlyFilter" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Year</label>
                    <input type="number" id="yearlyFilter" x-model.number="filters.year" min="2000" max="2099" step="1"
                           class="form-input {{ $fieldClass }}">
                </div>

                <button type="submit" :disabled="loading"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-brand-600 px-4 py-1.5 text-sm font-medium text-white hover:bg-brand-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 disabled:opacity-60 sm:w-auto">
                    <i class="fas fa-spinner fa-spin" x-show="loading" x-cloak aria-hidden="true"></i>
                    Apply
                </button>
            </form>

            <!-- Error state -->
            <div x-show="error" x-cloak role="alert"
                 class="mt-4 flex items-center justify-between gap-3 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/30 dark:text-red-300">
                <span x-text="error"></span>
                <button type="button" @click="fetch()" class="font-semibold underline hover:no-underline">Retry</button>
            </div>

            <!-- Charts -->
            <div class="mb-10 mt-4 grid grid-cols-1 gap-6" :class="isYearly ? '' : 'md:grid-cols-2'" :aria-busy="loading.toString()">
                <div class="relative rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                    <h2 class="mb-3 flex items-center gap-2 font-semibold">
                        <i class="fas fa-chart-pie" aria-hidden="true"></i> <span x-text="pieTitle"></span>
                    </h2>
                    <div x-ref="pie" x-show="!pieEmpty"></div>
                    <div x-show="pieEmpty" x-cloak class="flex h-80 flex-col items-center justify-center text-center text-sm text-gray-500 dark:text-gray-400">
                        <i class="fas fa-folder-open mb-2 text-3xl" aria-hidden="true"></i>
                        No expenses recorded for this period.
                    </div>
                    <div x-show="loading" x-cloak class="absolute inset-0 rounded-xl bg-white/60 dark:bg-gray-800/60 animate-pulse"></div>
                </div>

                <div class="relative rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                    <h2 class="mb-3 flex items-center gap-2 font-semibold">
                        <i class="fas fa-chart-bar" aria-hidden="true"></i> <span x-text="barTitle"></span>
                    </h2>
                    <div x-ref="bar"></div>
                    <div x-show="loading" x-cloak class="absolute inset-0 rounded-xl bg-white/60 dark:bg-gray-800/60 animate-pulse"></div>
                </div>

                <div class="relative rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
                    <h2 class="mb-3 flex items-center gap-2 font-semibold">
                        <i class="fas fa-chart-line" aria-hidden="true"></i> <span x-text="lineTitle"></span>
                    </h2>
                    <div x-ref="line"></div>
                    <div x-show="loading" x-cloak class="absolute inset-0 rounded-xl bg-white/60 dark:bg-gray-800/60 animate-pulse"></div>
                </div>
            </div>
        </div>
    </div>

@endsection
