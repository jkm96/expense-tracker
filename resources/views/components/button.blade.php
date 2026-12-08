{{-- variant: primary | secondary | danger | warning | ghost
     size: xs | sm | md
     target: Livewire action that shows a spinner and disables the button while it runs
     href: renders a link styled as a button --}}
@props(['variant' => 'primary', 'size' => 'md', 'target' => null, 'href' => null, 'icon' => null])

@php
    $variants = [
        'primary' => 'bg-brand-600 text-white hover:bg-brand-500 focus-visible:ring-brand-500',
        'secondary' => 'bg-white text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50 focus-visible:ring-brand-500 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-600 dark:hover:bg-gray-700',
        'danger' => 'bg-red-600 text-white hover:bg-red-500 focus-visible:ring-red-500',
        'warning' => 'bg-orange-500 text-white hover:bg-orange-400 focus-visible:ring-orange-500',
        'ghost' => 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus-visible:ring-brand-500 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white',
    ];
    $sizes = [
        'xs' => 'px-1.5 py-0.5 text-xs gap-1 !shadow-none',
        'sm' => 'px-2.5 py-1.5 text-xs gap-1.5',
        'md' => 'px-3.5 py-2 text-sm gap-2',
    ];
    $classes = 'inline-flex items-center justify-center rounded font-medium shadow-sm transition-colors '
        . 'focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 '
        . 'disabled:cursor-not-allowed disabled:opacity-60 '
        . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)<i class="fas {{ $icon }}" aria-hidden="true"></i>@endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}
            @if($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif>
        @if($target)
            <i class="fas fa-spinner fa-spin" wire:loading wire:target="{{ $target }}" aria-hidden="true"></i>
            @if($icon)<i class="fas {{ $icon }}" wire:loading.remove wire:target="{{ $target }}" aria-hidden="true"></i>@endif
        @elseif($icon)
            <i class="fas {{ $icon }}" aria-hidden="true"></i>
        @endif
        {{ $slot }}
    </button>
@endif
