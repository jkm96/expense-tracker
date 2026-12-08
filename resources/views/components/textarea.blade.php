@php
    $name = $attributes->wire('model')->value() ?: $attributes->get('name');
    $invalid = $name && $errors->has($name);
@endphp

<textarea {{ $attributes->merge([
        'rows' => 3,
        'class' => 'form-textarea ' . \App\View\FormStyles::control($invalid),
        'aria-invalid' => $invalid ? 'true' : null,
        'aria-describedby' => $invalid ? str_replace('.', '-', $name) . '-error' : null,
    ]) }}>{{ $slot }}</textarea>
