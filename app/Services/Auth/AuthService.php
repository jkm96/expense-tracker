<?php

namespace App\Services\Auth;

use App\Jobs\DispatchEmailNotificationsJob;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserVerification;
use App\Support\BaseService;
use App\Support\ServiceResponse;
use App\Utils\Constants\AppEmailType;
use App\Utils\Enums\AuditAction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class AuthService extends BaseService implements AuthServiceInterface
{
    private const RESET_LINK_SENT = 'A password reset link has been sent to your email';

    /**
     * Attempts allowed per window, as [attempts, seconds].
     */
    private const LOGIN_LIMIT = [5, 60];
    private const LOGIN_IP_LIMIT = [30, 60];
    private const REGISTER_LIMIT = [10, 3600];
    private const RESET_LINK_LIMIT = [10, 600];
    private const RESET_PASSWORD_LIMIT = [10, 600];

    public function registerUser(array $data): ServiceResponse
    {
        return $this->execute(function () use ($data) {
            if ($limited = $this->throttle('register', self::REGISTER_LIMIT)) {
                return $limited;
            }

            $user = User::create([
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'is_active' => 1,
            ]);

            $token = Str::random(100);
            UserVerification::create([
                'user_id' => $user->id,
                'token' => $token,
            ]);

            DispatchEmailNotificationsJob::dispatch([
                'type' => AppEmailType::USER_VERIFICATION,
                'recipientEmail' => $user->email,
                'username' => $user->username,
                'verificationUrl' => route('email.verification', ['token' => $token]),
            ]);

            return $user;
        }, 'Unable to create your account.', ['email' => $data['email'] ?? null], [], 'Account created successfully!');
    }

    public function verifyUserEmail(?string $token): ServiceResponse
    {
        return $this->execute(function () use ($token) {
            $verification = $token ? UserVerification::where('token', $token)->first() : null;

            if (!$verification) {
                return $this->error('Verification token has expired.');
            }

            $user = $verification->user;
            $expired = Carbon::parse($verification->created_at)->addDays(7)->lt(Carbon::now());

            if ($expired) {
                $verification->delete();
                return $this->error('Verification token has expired.');
            }

            if (!$user->is_email_verified) {
                $user->update([
                    'is_email_verified' => true,
                    'email_verified_at' => Carbon::now(),
                ]);
            }

            return $this->success($user, 'Email verified successfully.');
        }, 'Unable to verify your email.');
    }

    public function login(string $identifier, string $password): ServiceResponse
    {
        return $this->execute(function () use ($identifier, $password) {
            // Both are counted before the password check, so parallel guesses count too
            $account = Str::lower(Str::transliterate(trim($identifier)));
            $limited = $this->throttle('login', self::LOGIN_IP_LIMIT)
                ?? $this->throttle('login-account', self::LOGIN_LIMIT, $account);
            if ($limited) {
                return $limited;
            }

            $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
            $credentials = [$field => $identifier, 'password' => $password, 'is_email_verified' => 1, 'is_active' => 1];

            if (!Auth::attempt($credentials)) {
                return $this->error('Invalid credentials!');
            }

            RateLimiter::clear($this->throttleKey('login-account', $account));
            session()->regenerate();

            $userId = Auth::id();
            AuditLog::log(
                AuditAction::AUTH,
                $identifier,
                $userId,
                'User logged in successfully',
                'User',
                $userId,
                ['identifier' => $identifier, 'ip' => request()->ip()]
            );

            return $this->success(Auth::user(), 'Welcome, ' . $identifier);
        }, 'Unable to log you in.', ['identifier' => $identifier]);
    }

    public function logoutUser(): ServiceResponse
    {
        return $this->execute(function () {
            $user = Auth::user();

            if ($user) {
                AuditLog::log(
                    AuditAction::AUTH,
                    $user->username,
                    $user->id,
                    'User logged out successfully',
                    'User',
                    $user->id,
                    ['identifier' => $user->username, 'ip' => request()->ip()]
                );
            }

            Auth::logout();
            Session::flush();

            return null;
        }, 'Unable to log you out.', [], [], 'You have been logged out successfully.');
    }

    public function resetPassword(array $data): ServiceResponse
    {
        return $this->execute(function () use ($data) {
            if ($limited = $this->throttle('reset-password', self::RESET_PASSWORD_LIMIT)) {
                return $limited;
            }

            // The broker checks the hashed token and its expiry (config auth.passwords.users.expire)
            $status = Password::broker()->reset(
                [
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'password_confirmation' => $data['password_confirmation'] ?? $data['password'],
                    'token' => $data['token'],
                ],
                function (User $user, string $password) {
                    $user->forceFill(['password' => Hash::make($password)])->save();
                }
            );

            if ($status !== Password::PASSWORD_RESET) {
                return $this->error('Invalid or expired token.');
            }

            return null;
        }, 'Unable to reset your password.', ['email' => $data['email'] ?? null], [], 'Password reset successfully.');
    }

    public function sendPasswordResetLink(string $email): ServiceResponse
    {
        return $this->execute(function () use ($email) {
            // Per IP, whether or not the email exists
            if ($limited = $this->throttle('reset-link', self::RESET_LINK_LIMIT)) {
                return $limited;
            }

            $email = trim($email);
            $user = User::where('email', $email)->first();

            // Unknown emails and repeated requests get the same answer, so the
            // form reveals neither which emails exist nor the throttle
            if (!$user) {
                return $this->success(null, self::RESET_LINK_SENT);
            }

            $tokens = Password::broker()->getRepository();
            if ($tokens->recentlyCreatedToken($user)) {
                return $this->success(null, self::RESET_LINK_SENT);
            }

            // Stored hashed; only the emailed link carries the plain token
            $token = $tokens->create($user);

            DispatchEmailNotificationsJob::dispatch([
                'type' => AppEmailType::USER_FORGOT_PASSWORD,
                'recipientEmail' => $email,
                'username' => $user->username,
                'resetPassUrl' => route('reset.password', ['email' => $email, 'token' => $token]),
            ]);

            return null;
        }, 'Unable to send the password reset link.', [], [], self::RESET_LINK_SENT);
    }

    /**
     * Counts an attempt by this IP (and $subject, if given). Returns an error
     * response once the limit is used up, null otherwise.
     */
    private function throttle(string $action, array $limit, string $subject = ''): ?ServiceResponse
    {
        [$maxAttempts, $seconds] = $limit;
        $key = $this->throttleKey($action, $subject);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $wait = max(1, RateLimiter::availableIn($key));

            return $this->error("Too many attempts. Please try again in {$wait} seconds.");
        }

        RateLimiter::hit($key, $seconds);

        return null;
    }

    private function throttleKey(string $action, string $subject = ''): string
    {
        return "auth:{$action}:" . hash('sha256', $subject . '|' . request()->ip());
    }
}
