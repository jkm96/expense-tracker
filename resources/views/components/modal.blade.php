{{-- Accessible modal bound to a Livewire boolean: <x-modal wire:model="showForm" title="...">
     close: optional Livewire method called instead of just setting the property to false
     maxWidth: sm | md | lg | xl --}}
@props(['title' => null, 'maxWidth' => 'md', 'close' => null])

@php
    $model = $attributes->wire('model')->value();
    $id = $attributes->get('id', 'modal-' . \Illuminate\Support\Str::slug($model));
    $widths = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-2xl'];
    $closeExpression = $close ? '$wire.' . $close . '()' : 'show = false';
@endphp

<div x-data="{ show: @entangle($attributes->wire('model')).live }"
     x-show="show" x-cloak
     x-on:keydown.escape.window="if (show) {{ $closeExpression }}"
     class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto p-4 sm:items-center"
     role="dialog" aria-modal="true" @if($title) aria-labelledby="{{ $id }}-title" @endif
    {{ $attributes->whereDoesntStartWith('wire:model')->except('id') }}>
    <div x-show="show" x-transition.opacity
         class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm"
         x-on:click="{{ $closeExpression }}" aria-hidden="true"></div>

    <div x-show="show" x-trap.noscroll="show"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="relative flex max-h-[90vh] w-full flex-col overflow-hidden rounded-xl bg-white text-gray-900 shadow-xl ring-1 ring-black/5 dark:bg-gray-800 dark:text-gray-100 dark:ring-white/10 {{ $widths[$maxWidth] ?? $widths['md'] }}">
        @if($title)
            <div class="flex items-center justify-between gap-4 border-b border-gray-200 px-5 py-3 dark:border-gray-700">
                <h2 id="{{ $id }}-title" class="text-base font-semibold">{{ $title }}</h2>
                <button type="button" x-on:click="{{ $closeExpression }}"
                        class="rounded-md p-1 text-gray-500 dark:text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                        aria-label="Close">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
        @endif

        <div class="overflow-y-auto px-5 py-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex flex-col-reverse gap-2 border-t border-gray-200 bg-gray-50 px-5 py-3 sm:flex-row sm:justify-end dark:border-gray-700 dark:bg-gray-800/60">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
