@props(['count' => 3])

<div {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3']) }} aria-hidden="true">
    @for($i = 0; $i < $count; $i++)
        <div class="animate-pulse rounded bg-white p-2 ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700">
            <div class="mb-1.5 h-3.5 w-2/3 rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="mb-1.5 h-3 w-1/2 rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-3 w-1/3 rounded bg-gray-200 dark:bg-gray-700"></div>
        </div>
    @endfor
</div>
