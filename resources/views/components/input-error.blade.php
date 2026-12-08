@props(['for'])

@error($for)
    <p {{ $attributes->merge(['class' => 'mt-1 text-xs text-red-600 dark:text-red-400', 'id' => str_replace('.', '-', $for) . '-error']) }} role="alert">
        {{ $message }}
    </p>
@enderror
