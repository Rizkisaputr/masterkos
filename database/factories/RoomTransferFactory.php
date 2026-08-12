<?php

namespace Database\Factories;

use App\Models\RoomTransfer;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomTransfer>
 */
class RoomTransferFactory extends Factory
{
    protected $model = RoomTransfer::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'rental_contract_id' => RentalContract::factory(),
            'previous_room_id' => Room::factory(),
            'new_room_id' => Room::factory(),
            'transfer_date' => fake()->date(),
            'additional_cost' => fake()->numberBetween(0, 500000),
            'refund_amount' => fake()->numberBetween(0, 500000),
            'reason' => fake()->word(),
            'notes' => fake()->sentence(),
            'status' => 'draft',
            'created_by' => User::factory(),
        ];
    }
}
