<?php

namespace Tests\Feature\Services;

use App\Models\User;
use App\Services\Session\SessionServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionServiceTest extends TestCase
{
    use RefreshDatabase;

    private SessionServiceInterface $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SessionServiceInterface::class);
        $this->user = User::factory()->create(['password' => Hash::make('secret123')]);

        foreach (['current', 'phone', 'laptop'] as $id) {
            DB::table('sessions')->insert([
                'id' => $id,
                'user_id' => $this->user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/120.0',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
        }
    }

    public function test_get_user_sessions_adds_device_details(): void
    {
        $sessions = $this->service->getUserSessions($this->user->id)->data;

        $this->assertCount(3, $sessions);
        $this->assertNotNull($sessions->first()->browserName);
    }

    public function test_logout_session_removes_only_the_users_session_and_alerts(): void
    {
        $other = User::factory()->create();

        $this->assertTrue($this->service->logoutSession('phone', $other->id)->failed());
        $this->assertTrue($this->service->logoutSession('phone', $this->user->id)->succeeded());

        $this->assertSame(2, DB::table('sessions')->count());
        $this->assertSame(1, $this->user->notifications()->count());
    }

    public function test_logout_other_sessions_checks_the_password(): void
    {
        $wrong = $this->service->logoutOtherSessions($this->user->id, 'current', 'wrong');
        $this->assertSame('Incorrect password!', $wrong->message);
        $this->assertSame(3, DB::table('sessions')->count());

        $right = $this->service->logoutOtherSessions($this->user->id, 'current', 'secret123');
        $this->assertTrue($right->succeeded());
        $this->assertSame(['current'], DB::table('sessions')->pluck('id')->all());
        $this->assertSame(1, $this->user->notifications()->count());
    }
}
