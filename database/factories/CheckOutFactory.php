<?php

namespace Database\Factories;

use App\Models\CheckOut;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CheckOutFactory extends Factory
{
    protected $model = CheckOut::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'rental_contract_id' => RentalContract::factory(),
            'room_id' => Room::factory(),
            'check_out_at' => now(),
            'handled_by' => User::factory(),
        ];
    }
}
