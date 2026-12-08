@props(['padding' => true, 'compact' => false])

<div {{ $attributes->merge(['class' => 'rounded bg-white shadow-sm ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-gray-700' . ($padding ? ($compact ? ' p-2' : ' p-3') : '')]) }}>
    {{ $slot }}
</div>
