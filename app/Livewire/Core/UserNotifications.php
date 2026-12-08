<?php

namespace App\Livewire\Core;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Services\Notifications\NotificationServiceInterface;
use App\Utils\Constants\AppEventListener;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class UserNotifications extends Component
{
    use WithPagination, HandlesServiceResponse;

    private const PER_PAGE = 10;

    protected $queryString = [];
    public $unreadCount = 0;

    protected NotificationServiceInterface $notificationService;

    public function boot(NotificationServiceInterface $notificationService): void
    {
        $this->notificationService = $notificationService;
    }

    public function mount(): void
    {
        $this->loadUnreadCount();
    }

    #[On(AppEventListener::NOTIFICATION_SENT)]
    public function loadUnreadCount(): void
    {
        $result = $this->notificationService->getUnreadCount(Auth::id());
        if ($result->succeeded()) {
            $this->unreadCount = $result->data;
        }
        $this->dispatch('$refresh');
    }

    public function goToPreviousPage(): void
    {
        $this->previousPage();
    }

    public function goToNextPage(): void
    {
        $this->nextPage();
    }

    public function markAsRead($notificationId): void
    {
        $this->toastOnFailure($this->notificationService->markAsRead(Auth::id(), $notificationId));
        $this->loadUnreadCount();
    }

    public function markAllAsRead(): void
    {
        $this->toastResponse($this->notificationService->markAllAsRead(Auth::id()));
        $this->loadUnreadCount();
    }

    public function deleteNotification($notificationId): void
    {
        $this->toastResponse($this->notificationService->delete(Auth::id(), $notificationId));
        $this->loadUnreadCount();
    }

    public function deleteAllNotifications(): void
    {
        $this->toastResponse($this->notificationService->deleteAll(Auth::id()));
        $this->loadUnreadCount();
    }

    public function render()
    {
        $result = $this->notificationService->retrieveAll(Auth::id(), self::PER_PAGE);

        return view('livewire.core.user-notifications', [
            'notifications' => $result->data ?? new LengthAwarePaginator([], 0, self::PER_PAGE),
        ]);
    }
}
