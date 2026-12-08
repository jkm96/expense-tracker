<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelActivityObserverTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_created_while_logged_out_is_audited_as_its_own_owner(): void
    {
        $user = User::factory()->create(['username' => 'jane']);

        $log = AuditLog::where('model_type', User::class)->where('model_id', $user->id)->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('Jane', $log->actor);
    }

    public function test_a_users_own_records_are_attributed_to_them_while_logged_out(): void
    {
        $user = User::factory()->create();
        $verification = UserVerification::create(['user_id' => $user->id, 'token' => 'abc']);

        $log = AuditLog::where('model_type', UserVerification::class)->where('model_id', $verification->id)->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('System', $log->actor);
    }

    public function test_the_logged_in_user_is_the_actor(): void
    {
        $admin = User::factory()->create(['username' => 'admin']);
        $this->actingAs($admin);

        $other = User::factory()->create();
        $other->update(['is_active' => 0]);

        $log = AuditLog::where('model_id', $other->id)->where('action', 'Updated')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Admin', $log->actor);
    }
}
