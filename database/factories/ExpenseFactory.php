<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_number' => fake()->unique()->regexify('EXP-[0-9]{5}'),
            'property_id' => \App\Models\Property::factory(),
            'expense_category_id' => \App\Models\ExpenseCategory::factory(),
            'expense_date' => fake()->date('Y-m-d', 'now'),
            'description' => fake()->sentence(),
            'amount' => fake()->randomFloat(2, 100000, 5000000),
            'payment_method_id' => \App\Models\PaymentMethod::factory(),
            'recipient' => fake()->name(),
            'receipt_file' => null,
            'status' => fake()->randomElement(['draft', 'paid']),
            'approved_by' => null,
            'approved_at' => null,
            'notes' => fake()->optional()->sentence(),
            'created_by' => \App\Models\User::factory(),
        ];
    }
}
