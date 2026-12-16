<?php

namespace Tests\Feature;

use App\Livewire\Core\Expense\ExpenseList;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Smoke test: every page renders with the shared layout and components. */
class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_render(): void
    {
        foreach (['home', 'login.user', 'register.user', 'forgot.password'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('Skip to content')
                ->assertDontSee('jquery', false);
        }
    }

    public function test_authenticated_pages_render_with_navigation(): void
    {
        $user = User::factory()->create();
        Expense::factory()->for($user)->create(['name' => 'Coffee beans', 'amount' => 1250]);

        foreach (['user.dashboard', 'expense.manage', 'recurring.expense.manage', 'settings.manage'] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertSee('aria-current="page"', false)
                // Blade leaves directives in component attributes uncompiled
                ->assertDontSee('@js(', false)
                ->assertSee(route('expense.manage'));
        }

        $this->actingAs($user)
            ->get(route('expense.manage'))
            ->assertSee('Coffee beans')
            ->assertSee('KES 1,250.00');
    }

    public function test_more_filters_start_open_only_when_one_is_in_use(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ExpenseList::class)
            ->assertSeeHtml('x-data="{ more: false }"');

        Livewire::test(ExpenseList::class)
            ->set('sort', 'oldest')
            ->assertSeeHtml('x-data="{ more: true }"');
    }
}
