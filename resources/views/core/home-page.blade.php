@extends('layouts.app')

@section('title', 'Track your spending')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <span class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-500 text-white shadow-lg">
                <i class="fas fa-wallet text-2xl" aria-hidden="true"></i>
            </span>
            <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">Know where your money goes</h1>
            <p class="mt-4 text-lg text-gray-600 dark:text-gray-300">
                Record daily expenses in seconds, automate recurring bills, and see clear monthly and yearly
                breakdowns by category.
            </p>
            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <x-button :href="route('register.user')" class="px-6 py-3 text-base">Get started — it's free</x-button>
                <x-button :href="route('login.user')" variant="secondary" class="px-6 py-3 text-base">Log in</x-button>
            </div>
        </div>

        <div class="mx-auto mt-16 grid max-w-5xl grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach([
                ['fa-receipt', 'Quick entry', 'Add an expense with a name, amount, date and category.'],
                ['fa-sync-alt', 'Recurring expenses', 'Rent and subscriptions are recorded for you on schedule.'],
                ['fa-chart-pie', 'Insights', 'Charts by week, month and category show your spending trends.'],
            ] as [$icon, $title, $text])
                <x-card>
                    <i class="fas {{ $icon }} text-xl text-brand-600 dark:text-brand-400" aria-hidden="true"></i>
                    <h2 class="mt-3 font-semibold">{{ $title }}</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $text }}</p>
                </x-card>
            @endforeach
        </div>
    </div>
@endsection
