<?php

namespace Tests\Feature\Services;

use App\Jobs\DispatchEmailNotificationsJob;
use App\Models\User;
use App\Models\UserVerification;
use App\Services\Auth\AuthServiceInterface;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthServiceInterface $service;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $this->service = app(AuthServiceInterface::class);
    }

    public function test_register_creates_a_user_and_a_verification_token(): void
    {
        $result = $this->service->registerUser(['username' => 'jane', 'email' => 'jane@example.com', 'password' => 'secret123']);

        $this->assertTrue($result->succeeded());
        $this->assertSame('Account created successfully!', $result->message);
        $this->assertSame(1, UserVerification::where('user_id', $result->data->id)->count());
    }

    public function test_verify_email_rejects_an_unknown_token(): void
    {
        $result = $this->service->verifyUserEmail('missing');

        $this->assertTrue($result->failed());
        $this->assertSame('Verification token has expired.', $result->message);
    }

    public function test_verify_email(): void
    {
        $user = User::factory()->unverified()->create();
        UserVerification::create(['user_id' => $user->id, 'token' => 'good']);

        $result = $this->service->verifyUserEmail('good');
        $this->assertTrue($result->succeeded());
        $this->assertSame('Email verified successfully.', $result->message);
        $this->assertTrue((bool)$user->fresh()->is_email_verified);
    }

    public function test_verify_email_rejects_an_expired_token(): void
    {
        $user = User::factory()->unverified()->create();
        $verification = UserVerification::create(['user_id' => $user->id, 'token' => 'old']);
        $verification->forceFill(['created_at' => Carbon::now()->subDays(8)])->save();

        $result = $this->service->verifyUserEmail('old');

        $this->assertTrue($result->failed());
        $this->assertSame('Verification token has expired.', $result->message);
    }

    public function test_login_with_good_and_bad_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $bad = $this->service->login($user->username, 'wrong-password');
        $this->assertTrue($bad->failed());
        $this->assertSame('Invalid credentials!', $bad->message);

        $good = $this->service->login($user->email, 'secret123');
        $this->assertTrue($good->succeeded());
        $this->assertAuthenticatedAs($user);
    }

    /** Requests a reset link and returns the plain token from the emailed URL. */
    private function requestToken(User $user): string
    {
        $this->service->sendPasswordResetLink($user->email);

        $url = null;
        Queue::assertPushed(DispatchEmailNotificationsJob::class, function ($job) use (&$url) {
            $url = $job->jobPayload['resetPassUrl'] ?? null;
            return $url !== null;
        });

        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        return $query['token'];
    }

    public function test_reset_tokens_are_stored_hashed_and_work_once(): void
    {
        $user = User::factory()->create();
        $token = $this->requestToken($user);

        $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertNotSame($token, $stored);
        $this->assertTrue(Hash::check($token, $stored));

        $bad = $this->service->resetPassword(['email' => $user->email, 'password' => 'newpass1', 'token' => 'nope']);
        $this->assertSame('Invalid or expired token.', $bad->message);

        $good = $this->service->resetPassword(['email' => $user->email, 'password' => 'newpass1', 'token' => $token]);
        $this->assertTrue($good->succeeded());
        $this->assertTrue(Hash::check('newpass1', $user->fresh()->password));

        $reused = $this->service->resetPassword(['email' => $user->email, 'password' => 'newpass2', 'token' => $token]);
        $this->assertTrue($reused->failed());
    }

    public function test_reset_tokens_expire(): void
    {
        $user = User::factory()->create();
        $token = $this->requestToken($user);

        $this->travel(61)->minutes();

        $result = $this->service->resetPassword(['email' => $user->email, 'password' => 'newpass1', 'token' => $token]);
        $this->assertSame('Invalid or expired token.', $result->message);
    }

    public function test_reset_links_are_throttled_and_not_logged(): void
    {
        Log::spy();
        $user = User::factory()->create();

        $first = $this->service->sendPasswordResetLink($user->email);
        $second = $this->service->sendPasswordResetLink($user->email);

        $this->assertSame($first->message, $second->message);
        Queue::assertPushed(DispatchEmailNotificationsJob::class, 1);
        Log::shouldNotHaveReceived('info');
    }

    public function test_reset_link_answers_the_same_for_unknown_emails(): void
    {
        $user = User::factory()->create();

        $known = $this->service->sendPasswordResetLink($user->email);
        $unknown = $this->service->sendPasswordResetLink('nobody@example.com');

        $this->assertTrue($known->succeeded());
        $this->assertTrue($unknown->succeeded());
        $this->assertSame($known->message, $unknown->message);
        $this->assertSame(1, DB::table('password_reset_tokens')->count());
    }

    public function test_login_is_limited_per_account(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        foreach (range(1, 5) as $ignored) {
            $this->assertSame('Invalid credentials!', $this->service->login($user->email, 'wrong-password')->message);
        }

        // Case and padding must not open a new allowance, and the right password is refused too
        $blocked = $this->service->login(' ' . strtoupper($user->email), 'secret123');
        $this->assertStringStartsWith('Too many attempts.', $blocked->message);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->assertTrue($this->service->login($user->email, 'secret123')->succeeded());
    }

    public function test_a_successful_login_resets_the_account_limit(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        foreach (range(1, 2) as $ignored) {
            foreach (range(1, 4) as $alsoIgnored) {
                $this->service->login($user->email, 'wrong-password');
            }
            $this->assertTrue($this->service->login($user->email, 'secret123')->succeeded());
        }
    }

    public function test_login_is_limited_per_ip_across_accounts(): void
    {
        foreach (range(1, 30) as $i) {
            $this->assertSame('Invalid credentials!', $this->service->login("user{$i}", 'wrong-password')->message);
        }

        $this->assertStringStartsWith('Too many attempts.', $this->service->login('user31', 'wrong-password')->message);
    }

    public function test_registration_is_limited_per_ip(): void
    {
        foreach (range(1, 10) as $i) {
            $this->assertTrue($this->service->registerUser(
                ['username' => "user{$i}", 'email' => "user{$i}@example.com", 'password' => 'secret12345']
            )->succeeded());
        }

        $blocked = $this->service->registerUser(
            ['username' => 'user11', 'email' => 'user11@example.com', 'password' => 'secret12345']
        );
        $this->assertStringStartsWith('Too many attempts.', $blocked->message);
        $this->assertSame(10, User::count());
    }

    public function test_reset_requests_are_limited_per_ip(): void
    {
        foreach (range(1, 10) as $i) {
            $this->assertTrue($this->service->sendPasswordResetLink("nobody{$i}@example.com")->succeeded());
            $this->assertSame('Invalid or expired token.', $this->service->resetPassword(
                ['email' => "nobody{$i}@example.com", 'password' => 'newpass1234', 'token' => 'nope']
            )->message);
        }

        $this->assertStringStartsWith('Too many attempts.', $this->service->sendPasswordResetLink('a@example.com')->message);
        $this->assertStringStartsWith('Too many attempts.', $this->service->resetPassword(
            ['email' => 'a@example.com', 'password' => 'newpass1234', 'token' => 'nope']
        )->message);
    }
}
