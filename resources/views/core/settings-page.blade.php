@extends('layouts.app')

@section('content')

    <section class="container mx-auto">
        <livewire:core.audit-log-manager />
        <livewire:core.settings.active-sessions />
        <livewire:core.settings.logout-other-devices />
    </section>

@endsection
