<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statuses = ['available', 'occupied', 'maintenance', 'inactive'];
        $conditions = ['good', 'minor_damage', 'major_damage', 'renovation'];

        return [
            'property_id' => \App\Models\Property::factory(),
            'building_id' => \App\Models\Building::factory(),
            'floor_id' => \App\Models\Floor::factory(),
            'room_type_id' => \App\Models\RoomType::factory(),
            'code' => fake()->unique()->regexify('[A-Z]-[0-9]{3}'),
            'room_number' => fake()->unique()->numerify('###'),
            'name' => 'Kamar ' . fake()->word(),
            'size' => fake()->randomFloat(2, 12, 36),
            'capacity' => fake()->numberBetween(1, 3),
            'current_price' => fake()->randomFloat(2, 500000, 3000000),
            'deposit_amount' => fake()->randomFloat(2, 500000, 2000000),
            'status' => fake()->randomElement($statuses),
            'condition' => fake()->randomElement($conditions),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
