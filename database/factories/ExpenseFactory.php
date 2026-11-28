<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'category' => fake()->randomElement(Expense::CATEGORIES),
            'amount' => fake()->randomFloat(2, 100, 50000),
            'spent_at' => fake()->date(),
            'vendor' => fake()->company(),
            'note' => null,
        ];
    }
}
