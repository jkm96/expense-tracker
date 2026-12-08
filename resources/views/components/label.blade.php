@props(['value' => null, 'required' => false])

<label {{ $attributes->merge(['class' => 'mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200']) }}>
    {{ $value ?? $slot }}
    @if($required)
        <span class="text-red-500" aria-hidden="true">*</span>
    @endif
</label>
