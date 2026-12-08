@extends('layouts.app')

@section('content')

    <section class="container mx-auto p-2">
        <livewire:core.recurring-expense.recurring-expense-list />
        <livewire:core.recurring-expense.recurring-expense-form />
        <livewire:core.recurring-expense.recurring-expense-details />
        <livewire:core.recurring-expense.toggle-recurring-expense />
        <livewire:core.recurring-expense.delete-recurring-expense />
        <livewire:core.recurring-expense.export-recurring-expenses />
    </section>

@endsection
