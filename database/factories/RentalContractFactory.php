<?php

namespace Database\Factories;

use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RentalContractFactory extends Factory
{
    protected $model = RentalContract::class;

    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-1 year', 'now');
        $end = (clone $start)->modify('+1 year');
        return [
            'tenant_id' => Tenant::factory(),
            'property_id' => Property::factory(),
            'room_id' => Room::factory(),
            'contract_number' => 'CTR-' . strtoupper(fake()->unique()->bothify('??###')),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'rental_price' => fake()->numberBetween(500000, 3000000),
            'rental_cycle' => fake()->randomElement(['monthly', 'quarterly', 'semiannual', 'annual']),
            'rental_duration' => 12,
            'status' => 'active',
            'created_by' => User::factory(),
        ];
    }
}
