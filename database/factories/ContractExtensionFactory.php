<?php

namespace Database\Factories;

use App\Models\ContractExtension;
use App\Models\RentalContract;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContractExtensionFactory extends Factory
{
    protected $model = ContractExtension::class;

    public function definition(): array
    {
        $previousEnd = fake()->dateTimeBetween('-2 years', '-1 month');
        $newEnd = (clone $previousEnd)->modify('+1 year');

        return [
            'rental_contract_id' => RentalContract::factory(),
            'previous_end_date' => $previousEnd->format('Y-m-d'),
            'new_end_date' => $newEnd->format('Y-m-d'),
            'previous_price' => fake()->numberBetween(500000, 3000000),
            'new_price' => fake()->numberBetween(500000, 3000000),
            'extension_duration' => 12,
            'notes' => fake()->optional()->sentence(),
            'status' => 'pending',
            'created_by' => User::factory(),
        ];
    }
}
