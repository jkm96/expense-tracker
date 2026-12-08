<?php

namespace App\Livewire\Core\Settings;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Session\SessionServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Logs out every other session after the user confirms their password.
 */
class LogoutOtherDevices extends Component
{
    use HandlesServiceResponse;

    public $password;
    public $showLogoutOtherDevicesModal = false;

    protected SessionServiceInterface $sessionService;

    public function boot(SessionServiceInterface $sessionService): void
    {
        $this->sessionService = $sessionService;
    }

    public function confirmLogoutOtherDevices(): void
    {
        $this->resetValidation('password');

        if (!$this->password) {
            $this->addError('password', 'Please enter your password.');
            return;
        }

        $this->showLogoutOtherDevicesModal = true;
    }

    public function logoutOtherDevices(): void
    {
        $result = $this->sessionService->logoutOtherSessions(Auth::id(), session()->getId(), (string)$this->password);

        $this->showLogoutOtherDevicesModal = false;

        if ($result->failed()) {
            $this->addError('password', $result->message);
            return;
        }

        $this->password = '';
        $this->dispatch(AppEventListener::NOTIFICATION_SENT);
        $this->dispatch(AppEventListener::SESSIONS_UPDATED);
        $this->toast($result->message, 'info');
    }

    public function render()
    {
        return view('livewire.core.settings.logout-other-devices');
    }
}
