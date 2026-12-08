@props(['padding' => true])

<div {{ $attributes->merge(['class' => 'rounded-xl bg-white shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700' . ($padding ? ' p-4 sm:p-5' : '')]) }}>
    {{ $slot }}
</div>
