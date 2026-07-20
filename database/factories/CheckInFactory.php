<?php

namespace Database\Factories;

use App\Models\CheckIn;
use App\Models\Tenant;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CheckInFactory extends Factory
{
    protected $model = CheckIn::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'rental_contract_id' => RentalContract::factory(),
            'room_id' => Room::factory(),
            'check_in_at' => now(),
            'handled_by' => User::factory(),
        ];
    }
}
