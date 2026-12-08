{{-- Password input with a show/hide toggle. --}}
<div x-data="{ visible: false }" class="relative">
    <x-input {{ $attributes->merge(['class' => 'pr-10']) }} x-bind:type="visible ? 'text' : 'password'" type="password"/>
    <button type="button" x-on:click="visible = !visible"
            class="absolute inset-y-0 right-0 flex items-center rounded-r-md px-3 text-gray-500 dark:text-gray-400 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 dark:hover:text-gray-200"
            x-bind:aria-label="visible ? 'Hide password' : 'Show password'" aria-label="Show password">
        <i class="fas" x-bind:class="visible ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
    </button>
</div>
