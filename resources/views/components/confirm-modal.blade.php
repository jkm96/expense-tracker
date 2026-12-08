{{-- Confirmation dialog: <x-confirm-modal wire:model="showDeleteModal" title="Delete expense" confirm="delete">Message</x-confirm-modal>
     variant: danger | warning | primary --}}
@props(['title', 'confirm', 'confirmLabel' => 'Confirm', 'variant' => 'danger', 'close' => null])

@php
    $icons = [
        'danger' => 'fa-exclamation-triangle text-red-600 bg-red-100 dark:bg-red-900/40 dark:text-red-400',
        'warning' => 'fa-pause text-orange-600 bg-orange-100 dark:bg-orange-900/40 dark:text-orange-400',
        'primary' => 'fa-check text-brand-600 bg-brand-100 dark:bg-brand-900/40 dark:text-brand-400',
    ];
@endphp

<x-modal {{ $attributes->merge(['aria-label' => $title]) }} :close="$close" max-width="sm">
    <div class="flex items-start gap-4">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full fas {{ $icons[$variant] ?? $icons['danger'] }}" aria-hidden="true"></span>
        <div>
            <h2 class="text-base font-semibold">{{ $title }}</h2>
            <div class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $slot }}</div>
        </div>
    </div>

    <x-slot:footer>
        <x-button variant="secondary" x-on:click="{{ $close ? '$wire.' . $close . '()' : 'show = false' }}">Cancel</x-button>
        <x-button :variant="$variant" wire:click="{{ $confirm }}" :target="$confirm">{{ $confirmLabel }}</x-button>
    </x-slot:footer>
</x-modal>
