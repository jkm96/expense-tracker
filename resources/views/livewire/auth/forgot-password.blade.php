<x-auth-card title="Forgot your password?" subtitle="Enter your email and we'll send you a reset link.">
    <form wire:submit="sendResetLink" class="space-y-4">
        <x-form-field label="Email" for="email">
            <x-input id="email" type="email" wire:model="email" autocomplete="email" required autofocus/>
        </x-form-field>

        <x-button type="submit" class="w-full" target="sendResetLink">Send reset link</x-button>
    </form>

    <x-slot:footer>
        Remembered it? <x-link href="{{ route('login.user') }}">Back to log in</x-link>
    </x-slot:footer>
</x-auth-card>
