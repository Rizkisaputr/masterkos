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
    public function configure(): static
    {
        return $this->afterMaking(function (Deposit $deposit) { $contract=RentalContract::find($deposit->rental_contract_id); if($contract){$deposit->tenant_id=$contract->tenant_id;$deposit->room_id=$contract->room_id;} });
    }

    public function definition(): array
    {
        return [
            'deposit_number' => fake()->unique()->regexify('DEP-[0-9]{5}'),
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
