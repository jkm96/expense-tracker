<?php

namespace App\Livewire\Concerns;

use App\Support\ServiceResponse;
use App\Utils\Constants\AppEventListener;
use App\Utils\Constants\MessageType;

/**
 * Toast helpers for Livewire components that consume ServiceResponse objects.
 */
trait HandlesServiceResponse
{
    protected function toast(string $message, string $type = MessageType::SUCCESS): void
    {
        $this->dispatch(AppEventListener::GLOBAL_TOAST, details: [
            'message' => $message,
            'type' => $type,
        ]);
    }

    /**
     * Toasts the response: its error message on failure, otherwise
     * $successMessage (or the response's own message). Returns whether it succeeded.
     */
    protected function toastResponse(ServiceResponse $response, ?string $successMessage = null): bool
    {
        if ($response->failed()) {
            $this->toast($response->message ?? 'Something went wrong.', MessageType::ERROR);
            return false;
        }

        $message = $successMessage ?? $response->message;
        if ($message) {
            $this->toast($message);
        }

        return true;
    }

    /**
     * Toasts the response's error message on failure only. Returns whether it succeeded.
     */
    protected function toastOnFailure(ServiceResponse $response): bool
    {
        if ($response->failed()) {
            $this->toast($response->message ?? 'Something went wrong.', MessageType::ERROR);
            return false;
        }

        return true;
    }
}
