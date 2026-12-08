<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Auth\AuthServiceInterface;
use Livewire\Component;

class LogoutUser extends Component
{
    use HandlesServiceResponse;

    public function logout(AuthServiceInterface $authService)
    {
        $result = $authService->logoutUser();

        if ($result->failed()) {
            $this->toastOnFailure($result);
            return null;
        }

        return redirect()->route('login.user')->with('success', $result->message);
    }

    public function render()
    {
        return view('livewire.auth.logout-user');
    }
}
