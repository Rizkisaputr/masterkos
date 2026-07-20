<?php

namespace Database\Factories;

use App\Models\Building;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Building>
 */
class BuildingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => \App\Models\Property::factory(),
            'code' => fake()->unique()->regexify('BLD-[0-9]{3}'),
            'name' => fake()->word() . ' Building',
            'description' => fake()->sentence(),
            'total_floors' => fake()->numberBetween(1, 6),
            'is_active' => true,
        ];
    }
}
