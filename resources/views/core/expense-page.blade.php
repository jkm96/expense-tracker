@extends('layouts.app')

@section('content')

    <section class="container mx-auto p-2">
        <livewire:core.expense.expense-list />
        <livewire:core.expense.expense-form />
        <livewire:core.expense.expense-details />
        <livewire:core.expense.delete-expense />
        <livewire:core.expense.export-expenses />
    </section>

@endsection
