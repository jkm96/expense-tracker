<x-auth-card title="Welcome back" subtitle="Log in to keep tracking your expenses.">
    <form wire:submit="loginUser" class="space-y-4">
        <x-form-field label="Username or email" for="identifier">
            <x-input id="identifier" wire:model="identifier" autocomplete="username" required autofocus/>
        </x-form-field>

        <x-form-field for="password">
            <div class="mb-1 flex items-center justify-between">
                <x-label for="password" value="Password" class="!mb-0"/>
                <x-link href="{{ route('forgot.password') }}" class="text-xs">Forgot password?</x-link>
            </div>
            <x-password-input id="password" wire:model="password" autocomplete="current-password" required/>
        </x-form-field>

        <x-button type="submit" class="w-full" target="loginUser">Log in</x-button>
    </form>

    <x-slot:footer>
        No account yet? <x-link href="{{ route('register.user') }}">Create one</x-link>
    </x-slot:footer>
</x-auth-card>
