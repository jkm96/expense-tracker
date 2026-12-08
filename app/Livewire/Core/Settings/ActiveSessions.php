<?php

namespace App\Livewire\Core\Settings;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Session\SessionServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Lists the user's active sessions and logs out a single one.
 */
class ActiveSessions extends Component
{
    use HandlesServiceResponse;

    public $sessions = [];
    public $showLogoutModal = false;
    public $sessionIdToLogout;

    protected SessionServiceInterface $sessionService;

    public function boot(SessionServiceInterface $sessionService): void
    {
        $this->sessionService = $sessionService;
    }

    public function mount(): void
    {
        $this->loadSessions();
    }

    #[On(AppEventListener::SESSIONS_UPDATED)]
    public function loadSessions(): void
    {
        $result = $this->sessionService->getUserSessions(Auth::id());

        if ($this->toastOnFailure($result)) {
            $this->sessions = $result->data;
        }
    }

    public function confirmLogout($sessionId): void
    {
        $this->sessionIdToLogout = $sessionId;
        $this->showLogoutModal = true;
    }

    public function logoutSession(): void
    {
        if (!$this->sessionIdToLogout) {
            return;
        }

        $result = $this->sessionService->logoutSession($this->sessionIdToLogout, Auth::id());

        if ($this->toastResponse($result)) {
            $this->dispatch(AppEventListener::NOTIFICATION_SENT);
        }

        $this->sessionIdToLogout = null;
        $this->showLogoutModal = false;
        $this->loadSessions();
    }

    public function render()
    {
        return view('livewire.core.settings.active-sessions');
    }
}
