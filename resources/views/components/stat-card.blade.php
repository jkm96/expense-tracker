@props(['label', 'value', 'icon' => 'fa-wallet', 'color' => 'brand', 'hint' => null])

@php
    $colors = [
        'brand' => 'bg-brand-100 text-brand-600 dark:bg-brand-900/40 dark:text-brand-400',
        'orange' => 'bg-orange-100 text-orange-600 dark:bg-orange-900/40 dark:text-orange-400',
        'blue' => 'bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-400',
        'green' => 'bg-green-100 text-green-600 dark:bg-green-900/40 dark:text-green-400',
        'red' => 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400',
    ];
@endphp

<x-card {{ $attributes->merge(['class' => 'flex items-center gap-4']) }}>
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $colors[$color] ?? $colors['brand'] }}">
        <i class="fas {{ $icon }} text-lg" aria-hidden="true"></i>
    </span>
    <div class="min-w-0">
        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
        <p class="truncate text-lg font-bold">{{ $value }}</p>
        @if(filled((string) $hint))
            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</div>
        @endif
    </div>
</x-card>
