<?php

namespace Database\Factories;

use App\Models\Deposit;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DepositFactory extends Factory
{
    protected $model = Deposit::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'rental_contract_id' => RentalContract::factory(),
            'room_id' => Room::factory(),
            'amount' => fake()->numberBetween(500000, 2000000),
            'received_date' => now(),
            'payment_method_id' => PaymentMethod::factory(),
            'status' => 'paid',
            'created_by' => User::factory(),
        ];
    }
}
