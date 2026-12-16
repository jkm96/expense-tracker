<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Auth\AuthServiceInterface;
use Illuminate\Validation\Rules;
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
            'email' => 'required|email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'token' => 'required',
        ]);

        $result = $authService->resetPassword([
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
            'token' => $this->token,
        ]);

        if (!$this->toastOnFailure($result)) {
            return null;
        }

        return redirect()->route('login.user')->with('success', $result->message ?? 'Your password has been reset.');
    }

    public function render()
    {
        return view('livewire.auth.reset-password');
    }
}
