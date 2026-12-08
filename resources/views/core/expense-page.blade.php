@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
        <livewire:core.expense.expense-list/>
        <livewire:core.expense.expense-form/>
        <livewire:core.expense.expense-details/>
        <livewire:core.expense.delete-expense/>
        <livewire:core.expense.export-expenses/>
    </div>
@endsection
