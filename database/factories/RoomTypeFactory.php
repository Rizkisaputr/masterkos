<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomType>
 */
class RoomTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $names = ['Kamar Standar', 'Kamar Deluxe', 'Kamar VIP', 'Kamar Eksekutif', 'Kamar Superior'];
        $bathroom = ['private', 'shared', 'none'];

        return [
            'company_id' => fn () => app(\App\Services\CompanyContext::class)->current()?->id ?? Company::factory(),
            'code' => fake()->unique()->regexify('RT-[0-9]{3}'),
            'name' => fake()->randomElement($names),
            'slug' => fake()->slug(),
            'description' => fake()->sentence(),
            'default_capacity' => fake()->numberBetween(1, 3),
            'default_size' => fake()->randomFloat(2, 12, 36),
            'bathroom_type' => fake()->randomElement($bathroom),
            'daily_price' => fake()->randomFloat(2, 50000, 300000),
            'weekly_price' => fake()->randomFloat(2, 300000, 1500000),
            'monthly_price' => fake()->randomFloat(2, 500000, 3000000),
            'quarterly_price' => fake()->randomFloat(2, 1500000, 8000000),
            'semiannual_price' => fake()->randomFloat(2, 3000000, 15000000),
            'annual_price' => fake()->randomFloat(2, 6000000, 30000000),
            'default_deposit' => fake()->randomFloat(2, 500000, 2000000),
            'administration_fee' => fake()->randomFloat(2, 25000, 100000),
            'is_active' => true,
        ];
    }
}
