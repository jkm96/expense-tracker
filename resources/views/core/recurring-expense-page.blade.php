@extends('layouts.app')

@section('title', 'Recurring expenses')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
        <livewire:core.recurring-expense.recurring-expense-list/>
        <livewire:core.recurring-expense.recurring-expense-form/>
        <livewire:core.recurring-expense.recurring-expense-details/>
        <livewire:core.recurring-expense.toggle-recurring-expense/>
        <livewire:core.recurring-expense.delete-recurring-expense/>
        <livewire:core.recurring-expense.export-recurring-expenses/>
    </div>
@endsection
