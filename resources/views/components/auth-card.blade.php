@props(['title', 'subtitle' => null])

<div class="flex justify-center px-4 py-12 sm:py-16">
    <div class="w-full max-w-md">
        <div class="mb-6 text-center">
            <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-500 text-white shadow">
                <i class="fas fa-wallet text-xl" aria-hidden="true"></i>
            </span>
            <h1 class="text-2xl font-bold tracking-tight">{{ $title }}</h1>
            @if($subtitle)
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
            @endif
        </div>
        <x-card class="p-6 sm:p-8">
            {{ $slot }}
        </x-card>
        @isset($footer)
            <div class="mt-6 text-center text-sm text-gray-600 dark:text-gray-400">{{ $footer }}</div>
        @endisset
    </div>
</div>
