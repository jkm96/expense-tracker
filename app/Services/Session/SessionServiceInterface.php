<?php

namespace App\Services\Session;

use App\Support\ServiceResponse;

interface SessionServiceInterface
{
    /** data: Collection of the user's sessions with device details. */
    public function getUserSessions(int $userId): ServiceResponse;

    /** Logs out one of the user's sessions and alerts the user. */
    public function logoutSession(string $sessionId, int $userId): ServiceResponse;

    /** Checks $password, then logs out every session but $currentSessionId and alerts the user. */
    public function logoutOtherSessions(int $userId, string $currentSessionId, string $password): ServiceResponse;
}
