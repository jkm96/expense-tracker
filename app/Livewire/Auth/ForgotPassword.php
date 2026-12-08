<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Auth\AuthServiceInterface;
use Livewire\Component;

class ForgotPassword extends Component
{
    use HandlesServiceResponse;

    public $email;
    public $message;

    public function sendResetLink(AuthServiceInterface $authService)
    {
        $this->validate([
            'email' => 'required|email',
        ]);

        $result = $authService->sendPasswordResetLink($this->email);
        if (!$this->toastResponse($result)) {
            return null;
        }

        $this->reset(['email']);

        return redirect()->back();
    }

    public function render()
    {
        return view('livewire.auth.forgot-password');
    }
}
