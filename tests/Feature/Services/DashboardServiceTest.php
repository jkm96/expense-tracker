<?php

namespace Tests\Feature\Services;

use App\Models\Expense;
use App\Models\User;
use App\Services\Dashboard\DashboardServiceInterface;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private DashboardServiceInterface $service;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-08 09:00:00');
        $this->service = app(DashboardServiceInterface::class);
        $this->user = User::factory()->create();

        Expense::factory()->for($this->user)->create(['date' => '2026-12-02', 'amount' => 100, 'category' => 'food']);
        Expense::factory()->for($this->user)->create(['date' => '2026-12-09', 'amount' => 40, 'category' => 'transport']);
        Expense::factory()->for($this->user)->create(['date' => '2026-03-15', 'amount' => 60, 'category' => 'food']);
        Expense::factory()->create(['date' => '2026-12-02', 'amount' => 999]); // another user's
        Expense::factory()->for($this->user)->create(['date' => '2025-12-05', 'amount' => 7, 'category' => 'other']); // last December
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_data_totals_the_users_expenses(): void
    {
        $data = $this->service->getDashboardData($this->user->id)->data;

        $this->assertEquals(207, $data['totalExpenses']);
        $this->assertEquals(140, $data['monthlyTotal']); // last December is not counted
        $this->assertEquals(0, $data['lastMonthTotal']); // nothing in November
        $this->assertEquals(200, $data['yearlyTotal']);
        $this->assertSame('December', $data['currentMonth']);
        $this->assertCount(4, $data['expenses']);
    }

    public function test_monthly_chart_buckets_by_seven_day_week(): void
    {
        $data = $this->service->monthlyChart($this->user->id, '2026-12')->data;

        $this->assertSame(['W01 (1-7)', 'W02 (8-14)', 'W03 (15-21)', 'W04 (22-28)', 'W05 (29-31)'], $data['labels']);
        $food = collect($data['series'])->firstWhere('name', 'Food');
        $transport = collect($data['series'])->firstWhere('name', 'Transport');
        $this->assertEquals([100, 0, 0, 0, 0], $food['data']);
        $this->assertEquals([0, 40, 0, 0, 0], $transport['data']);
    }

    public function test_yearly_chart_has_twelve_months(): void
    {
        $data = $this->service->yearlyChart($this->user->id, 2026)->data;

        $this->assertCount(12, $data['labels']);
        $food = collect($data['series'])->firstWhere('name', 'Food');
        $this->assertEquals(60, $food['data'][2]);   // March
        $this->assertEquals(100, $food['data'][11]); // December
    }

    public function test_pie_chart_sums_per_category(): void
    {
        $monthly = $this->service->pieChart($this->user->id, 'monthly', '2026-12', 2026)->data;
        $yearly = $this->service->pieChart($this->user->id, 'yearly', '2026-12', 2026)->data;

        $foodIndex = array_search('Food', $monthly['pieLabels']);
        $this->assertEquals(100, $monthly['pieData'][$foodIndex]);
        $this->assertEquals(160, $yearly['pieData'][$foodIndex]);
    }

    public function test_chart_endpoints_return_the_same_json_shape(): void
    {
        $this->actingAs($this->user)
            ->getJson(route('chart.data.monthly', ['month' => '2026-12']))
            ->assertOk()->assertJsonStructure(['labels', 'series' => [['name', 'data']]]);

        $this->actingAs($this->user)
            ->getJson(route('chart.data.pie', ['type' => 'yearly', 'year' => 2026]))
            ->assertOk()->assertJsonStructure(['pieLabels', 'pieData']);
    }
}
