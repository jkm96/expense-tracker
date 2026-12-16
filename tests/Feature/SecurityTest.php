<?php

namespace Tests\Feature;

use App\Livewire\Auth\RegisterUser;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_and_reset_share_the_password_rule(): void
    {
        foreach (['short1', 'onlyletters', '12345678901'] as $weak) {
            foreach ([
                Livewire::test(RegisterUser::class),
                Livewire::test(ResetPassword::class, ['token' => 'token']),
            ] as $component) {
                $component->set('password', $weak)->set('password_confirmation', $weak);
                $component->call($component->instance() instanceof RegisterUser ? 'registerUser' : 'resetPassword')
                    ->assertHasErrors('password');
            }
        }
    }

    public function test_reset_form_does_not_reveal_unknown_emails(): void
    {
        Livewire::test(ResetPassword::class, ['token' => 'token'])
            ->set('email', 'nobody@example.com')
            ->set('password', 'newpass1234')
            ->set('password_confirmation', 'newpass1234')
            ->call('resetPassword')
            ->assertHasNoErrors();
    }

    public function test_forwarded_headers_are_ignored_without_a_trusted_proxy(): void
    {
        $this->get('/up', [
            'X-Forwarded-For' => '203.0.113.9',
            'X-Forwarded-Host' => 'evil.example',
            'X-Forwarded-Proto' => 'https',
        ])->assertOk();

        $this->assertSame('127.0.0.1', request()->ip());
        $this->assertNotSame('evil.example', request()->getHost());
        $this->assertFalse(request()->secure());
    }

    public function test_seeder_needs_a_configured_password(): void
    {
        config(['app.seed_admin_password' => null]);
        $this->seed(UserSeeder::class);
        $this->assertSame(0, User::count());

        config(['app.seed_admin_password' => 'from-the-environment-1']);
        $this->seed(UserSeeder::class);
        $this->assertTrue(Hash::check('from-the-environment-1', User::sole()->password));
    }
}
