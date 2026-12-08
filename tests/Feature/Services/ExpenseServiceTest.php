<?php

namespace Tests\Feature\Services;

use App\Models\Expense;
use App\Models\User;
use App\Services\Expense\ExpenseServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseServiceTest extends TestCase
{
    use RefreshDatabase;

    private ExpenseServiceInterface $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ExpenseServiceInterface::class);
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_create_titles_the_name_adds_a_default_note_and_notifies_the_user(): void
    {
        $result = $this->service->create($this->user->id, [
            'name' => 'weekly groceries',
            'amount' => 1500,
            'date' => now()->toDateString(),
            'category' => 'food',
            'notes' => null,
        ]);

        $this->assertTrue($result->succeeded());
        $this->assertSame('Expense added successfully!', $result->message);
        $this->assertSame('Weekly Groceries', $result->data->name);
        $this->assertSame('Purchased food items: Weekly Groceries', $result->data->notes);
        $this->assertSame(1, $this->user->notifications()->count());
    }

    public function test_update_and_delete_only_touch_the_users_own_expenses(): void
    {
        $own = Expense::factory()->for($this->user)->create();
        $other = Expense::factory()->create();

        $data = ['name' => 'rent', 'amount' => 10, 'date' => now()->toDateString(), 'category' => 'utilities', 'notes' => 'x'];

        $this->assertTrue($this->service->update($this->user->id, $own->id, $data)->succeeded());
        $this->assertSame('Rent', $own->fresh()->name);

        $denied = $this->service->update($this->user->id, $other->id, $data);
        $this->assertTrue($denied->failed());
        $this->assertSame('Expense not found.', $denied->message);

        $this->assertTrue($this->service->delete($this->user->id, $other->id)->failed());
        $this->assertNotNull($other->fresh());

        $this->assertTrue($this->service->delete($this->user->id, $own->id)->succeeded());
        $this->assertNull($own->fresh());
    }

    public function test_find_fails_for_another_users_expense(): void
    {
        $other = Expense::factory()->create();

        $this->assertTrue($this->service->find($this->user->id, $other->id)->failed());
    }

    public function test_load_grouped_page_groups_by_month_and_totals(): void
    {
        Expense::factory()->for($this->user)->create(['date' => '2026-11-03', 'amount' => 100, 'category' => 'food']);
        Expense::factory()->for($this->user)->create(['date' => '2026-11-20', 'amount' => 50, 'category' => 'food']);
        Expense::factory()->for($this->user)->create(['date' => '2026-12-01', 'amount' => 25, 'category' => 'transport']);
        Expense::factory()->create(['date' => '2026-12-01']); // another user's

        $result = $this->service->loadGroupedPage($this->user->id, [
            'filter' => 'all', 'search' => null, 'current_page' => 1, 'per_page' => 10,
        ], collect());

        $this->assertTrue($result->succeeded());
        $this->assertSame(3, $result->data['total']);
        $this->assertFalse($result->data['hasMorePages']);
        $this->assertEquals(150, $result->data['totals']['2026 - November']);
        $this->assertEquals(25, $result->data['totals']['2026 - December']);
    }

    public function test_paginate_filters_by_category_and_search(): void
    {
        Expense::factory()->for($this->user)->create(['name' => 'Bus', 'category' => 'transport']);
        Expense::factory()->for($this->user)->create(['name' => 'Lunch', 'category' => 'food']);

        $byCategory = $this->service->paginateForUser($this->user->id, ['filter' => 'transport']);
        $bySearch = $this->service->paginateForUser($this->user->id, ['filter' => 'all', 'search' => 'Lun']);

        $this->assertSame(['Bus'], $byCategory->data->pluck('name')->all());
        $this->assertSame(['Lunch'], $bySearch->data->pluck('name')->all());
    }

    public function test_paginate_filters_by_date_range_and_sorts_oldest_first(): void
    {
        Expense::factory()->for($this->user)->create(['name' => 'Early', 'date' => '2026-11-01']);
        Expense::factory()->for($this->user)->create(['name' => 'Middle', 'date' => '2026-11-15']);
        Expense::factory()->for($this->user)->create(['name' => 'Late', 'date' => '2026-12-01']);

        $ranged = $this->service->paginateForUser($this->user->id, ['from' => '2026-11-10', 'to' => '2026-12-01']);
        $oldestFirst = $this->service->paginateForUser($this->user->id, ['sort' => 'oldest']);

        $this->assertSame(['Late', 'Middle'], $ranged->data->pluck('name')->all());
        $this->assertSame(['Early', 'Middle', 'Late'], $oldestFirst->data->pluck('name')->all());
    }
}
