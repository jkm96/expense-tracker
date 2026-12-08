<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Auth\AuthServiceInterface;
use Illuminate\Validation\Rules;
use Livewire\Component;

class RegisterUser extends Component
{
    use HandlesServiceResponse;

    public $username;
    public $email;
    public $password;
    public $password_confirmation;
    public $isCreated = false;

    public function render()
    {
        return view('livewire.auth.register-user');
    }

    public function registerUser(AuthServiceInterface $authService): void
    {
        $this->validate([
            'username' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $result = $authService->registerUser([
            'username' => $this->username,
            'email' => $this->email,
            'password' => $this->password,
        ]);

        if (!$this->toastResponse($result)) {
            return;
        }

        $this->reset(['username', 'email', 'password', 'password_confirmation']);
        $this->isCreated = true;
    }
}
