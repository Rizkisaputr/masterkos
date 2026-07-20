<?php

namespace Database\Factories;

use App\Models\Floor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Floor>
 */
class FloorFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'building_id' => \App\Models\Building::factory(),
            'floor_number' => fake()->numberBetween(1, 10),
            'name' => 'Lantai ' . fake()->numberBetween(1, 10),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
