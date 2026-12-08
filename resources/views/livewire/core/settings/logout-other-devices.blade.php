<x-card>
    <h3 class="font-semibold">Log out other devices</h3>
    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
        Sign out every session except this one. For your security, confirm with your password.
    </p>

    <form wire:submit="confirmLogoutOtherDevices" class="mt-4 flex max-w-xl flex-col gap-3 sm:flex-row sm:items-start">
        <x-form-field label="Current password" for="logout-others-password" error="password" class="flex-1">
            <x-password-input id="logout-others-password" wire:model="password" autocomplete="current-password"/>
        </x-form-field>
        <x-button type="submit" variant="danger" icon="fa-sign-out-alt" class="sm:mt-6" target="confirmLogoutOtherDevices">
            Log out other devices
        </x-button>
    </form>

    <x-confirm-modal wire:model="showLogoutOtherDevicesModal" title="Log out other devices?" confirm="logoutOtherDevices" confirm-label="Log out">
        All other devices signed in to your account will be logged out.
    </x-confirm-modal>
</x-card>
