<div>
    @if($isCreated)
        <x-auth-card title="Check your inbox">
            <div class="text-center">
                <span class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-green-100 text-green-600 dark:bg-green-900/40 dark:text-green-400">
                    <i class="fas fa-envelope-open-text text-xl" aria-hidden="true"></i>
                </span>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Your account has been created. We've sent a verification link to your email address —
                    open it to activate your account.
                </p>
                <x-button :href="route('login.user')" class="mt-6 w-full">Continue to log in</x-button>
            </div>
        </x-auth-card>
    @else
        <x-auth-card title="Create your account" subtitle="Track and categorize your daily expenses.">
            <form wire:submit="registerUser" class="space-y-4">
                <x-form-field label="Username" for="username">
                    <x-input id="username" wire:model="username" autocomplete="username" required autofocus/>
                </x-form-field>

                <x-form-field label="Email" for="email">
                    <x-input id="email" type="email" wire:model="email" autocomplete="email" required/>
                </x-form-field>

                <x-form-field label="Password" for="password">
                    <x-password-input id="password" wire:model="password" autocomplete="new-password" required/>
                </x-form-field>

                <x-form-field label="Confirm password" for="password_confirmation">
                    <x-password-input id="password_confirmation" wire:model="password_confirmation" autocomplete="new-password" required/>
                </x-form-field>

                <x-button type="submit" class="w-full" target="registerUser">Create account</x-button>
            </form>

            <x-slot:footer>
                Already have an account? <x-link href="{{ route('login.user') }}">Log in</x-link>
            </x-slot:footer>
        </x-auth-card>
    @endif
</div>
