<?php

namespace Database\Factories;

use App\Models\Inventory;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryFactory extends Factory
{
    protected $model = Inventory::class;

    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'code' => 'INV-' . strtoupper(fake()->unique()->bothify('??###')),
            'name' => fake()->word(),
            'quantity' => fake()->numberBetween(1, 50),
            'unit' => fake()->randomElement(['pcs', 'unit', 'buah', 'pak']),
            'condition' => 'good',
            'status' => 'available',
        ];
    }
}
