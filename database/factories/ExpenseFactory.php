<?php

namespace Database\Factories;

use App\Models\User;
use App\Utils\Enums\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Expense>
 */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => ucfirst(fake()->word()),
            'amount' => fake()->randomFloat(2, 10, 5000),
            'date' => now()->toDateString(),
            'category' => fake()->randomElement(ExpenseCategory::values()),
            'notes' => fake()->sentence(),
        ];
    }
}
