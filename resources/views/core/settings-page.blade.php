@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <x-page-header title="Settings" subtitle="Manage your account security and review activity."/>

        <div class="space-y-8">
            <section aria-labelledby="security-heading">
                <h2 id="security-heading" class="mb-3 text-lg font-semibold">Security</h2>
                <div class="space-y-4">
                    <livewire:core.settings.active-sessions/>
                    <livewire:core.settings.logout-other-devices/>
                </div>
            </section>

            <section aria-labelledby="activity-heading">
                <h2 id="activity-heading" class="mb-3 text-lg font-semibold">Activity</h2>
                <livewire:core.audit-log-manager/>
            </section>
        </div>
    </div>
@endsection
