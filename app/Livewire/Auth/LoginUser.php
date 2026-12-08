<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Auth\AuthServiceInterface;
use Livewire\Component;

class LoginUser extends Component
{
    use HandlesServiceResponse;

    public $identifier; // Username or email
    public $password;

    public function loginUser(AuthServiceInterface $authService)
    {
        $this->validate([
            'identifier' => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        $result = $authService->login($this->identifier, $this->password);

        if ($this->toastResponse($result)) {
            session()->flash('success', $result->message);
            return redirect()->intended(route('user.dashboard'));
        }

        $this->reset(['identifier', 'password']);
        return redirect()->back();
    }

    public function render()
    {
        return view('livewire.auth.login-user');
    }
}
