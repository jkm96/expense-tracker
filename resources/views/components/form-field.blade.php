{{-- Label + control (slot) + hint + validation error. `for` is the control id,
     `error` the validation key (defaults to `for`). --}}
@props(['label' => null, 'for' => null, 'error' => null, 'hint' => null, 'required' => false])

<div {{ $attributes }}>
    @if($label)
        <x-label :for="$for" :value="$label" :required="$required"/>
    @endif

    {{ $slot }}

    @if($hint)
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</p>
    @endif

    @if($error ?? $for)
        <x-input-error :for="$error ?? $for"/>
    @endif
</div>
