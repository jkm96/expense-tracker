@props(['title', 'description' => null, 'icon' => 'fa-folder-open'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 px-6 py-12 text-center dark:border-gray-700']) }}>
    <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500">
        <i class="fas {{ $icon }} text-xl" aria-hidden="true"></i>
    </span>
    <h3 class="text-sm font-semibold">{{ $title }}</h3>
    @if($description)
        <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
    @endif
    @if($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
