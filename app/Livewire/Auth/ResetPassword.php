<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Auth\AuthServiceInterface;
use Livewire\Component;

class ResetPassword extends Component
{
    use HandlesServiceResponse;

    public $email;
    public $password;
    public $password_confirmation;
    public $token;

    public function mount($token)
    {
        $this->token = $token;
    }

    public function resetPassword(AuthServiceInterface $authService)
    {
        $this->validate([
            'email' => 'required|email|exists:users,email',
            'password' => 'required|min:6|confirmed',
            'token' => 'required',
        ]);

        $result = $authService->resetPassword([
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
            'token' => $this->token,
        ]);

        if (!$this->toastResponse($result)) {
            return redirect()->back();
        }

        $this->dispatch('delayed-redirect', route('login.user'));
        return null;
    }

    public function render()
    {
        return view('livewire.auth.reset-password');
    }
}
