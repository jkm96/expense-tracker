@props(['icon' => null])

@php
    $name = $attributes->wire('model')->value() ?: $attributes->get('name');
    $invalid = $name && $errors->has($name);
    $classes = \App\View\FormStyles::control($invalid) . ($icon ? ' pl-9' : '');
@endphp

@if($icon)
    <div class="relative">
        <i class="fas {{ $icon }} pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400" aria-hidden="true"></i>
@endif
<input {{ $attributes->merge([
        'type' => 'text',
        'class' => 'form-input ' . $classes,
        'aria-invalid' => $invalid ? 'true' : null,
        'aria-describedby' => $invalid ? str_replace('.', '-', $name) . '-error' : null,
    ]) }}>
@if($icon)
    </div>
@endif
