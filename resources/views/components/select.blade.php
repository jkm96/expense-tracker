@php
    $name = $attributes->wire('model')->value() ?: $attributes->get('name');
    $invalid = $name && $errors->has($name);
@endphp

<select {{ $attributes->merge([
        'class' => 'form-select ' . \App\View\FormStyles::control($invalid),
        'aria-invalid' => $invalid ? 'true' : null,
        'aria-describedby' => $invalid ? str_replace('.', '-', $name) . '-error' : null,
    ]) }}>
    {{ $slot }}
</select>
