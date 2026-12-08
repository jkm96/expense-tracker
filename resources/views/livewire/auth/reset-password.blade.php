<x-auth-card title="Choose a new password">
    <form wire:submit="resetPassword" class="space-y-4">
        <x-form-field label="Email" for="email">
            <x-input id="email" type="email" wire:model="email" autocomplete="email" required autofocus/>
        </x-form-field>

        <x-form-field label="New password" for="password">
            <x-password-input id="password" wire:model="password" autocomplete="new-password" required/>
        </x-form-field>

        <x-form-field label="Confirm new password" for="password_confirmation">
            <x-password-input id="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required/>
        </x-form-field>

        <x-button type="submit" class="w-full" target="resetPassword">Reset password</x-button>
    </form>
</x-auth-card>
