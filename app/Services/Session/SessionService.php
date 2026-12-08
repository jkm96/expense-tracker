<?php

namespace App\Services\Session;

use App\Models\User;
use App\Services\Notifications\NotificationServiceInterface;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Enums\NotificationType;
use App\Utils\Helpers\SessionHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SessionService extends BaseService implements SessionServiceInterface
{
    public function __construct(private readonly NotificationServiceInterface $notificationService)
    {
    }

    public function getUserSessions(int $userId): ServiceResponse
    {
        return $this->execute(function () use ($userId) {
            return DB::table('sessions')
                ->where('user_id', $userId)
                ->orderByDesc('last_activity')
                ->get()
                ->map(function ($session) {
                    $session->deviceType = SessionHelper::getDeviceType($session->user_agent);
                    $session->deviceName = SessionHelper::getDeviceName($session->user_agent);
                    $session->browserName = SessionHelper::getBrowserName($session->user_agent);
                    return $session;
                });
        }, 'Unable to load active sessions.', ['user_id' => $userId]);
    }

    public function logoutSession(string $sessionId, int $userId): ServiceResponse
    {
        return $this->execute(function () use ($sessionId, $userId) {
            $session = DB::table('sessions')->where('id', $sessionId)->where('user_id', $userId)->first();

            if (!$session) {
                return $this->error('Session not found.');
            }

            DB::table('sessions')->where('id', $sessionId)->delete();

            $this->notificationService->notifyUser($userId, $this->buildSessionMessage($session), NotificationType::ALERT);

            return null;
        }, 'Unable to log out the device.', ['user_id' => $userId], [], 'Device logged out successfully!');
    }

    public function logoutOtherSessions(int $userId, string $currentSessionId, string $password): ServiceResponse
    {
        return $this->execute(function () use ($userId, $currentSessionId, $password) {
            if (!$this->validatePassword($userId, $password)) {
                return $this->error('Incorrect password!');
            }

            $sessions = DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->get();

            DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->delete();

            $message = $sessions->map(fn ($session) => $this->buildSessionMessage($session))->implode("\n");
            $this->notificationService->notifyUser(
                $userId,
                "You have logged out from the following devices:\n" . $message,
                NotificationType::ALERT
            );

            return null;
        }, 'Unable to log out other devices.', ['user_id' => $userId], [], 'Other devices logged out successfully!');
    }

    private function validatePassword(int $userId, string $password): bool
    {
        $user = User::find($userId);

        return $user && Hash::check($password, $user->password);
    }

    private function buildSessionMessage($session): string
    {
        $deviceName = SessionHelper::getDeviceName($session->user_agent);
        $browser = SessionHelper::getBrowserName($session->user_agent);
        $ip = $session->ip_address;
        $lastActivity = Carbon::parse($session->last_activity)->format('Y-m-d h:i A');

        return "{$deviceName} using {$browser} (IP: {$ip}, Last Active: {$lastActivity})";
    }
}
