<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Property;
use App\Models\Room;
use App\Models\ProspectiveTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'room_id' => Room::factory(),
            'prospective_tenant_id' => ProspectiveTenant::factory(),
            'reservation_date' => now(),
            'planned_check_in_date' => now()->addDays(7),
            'rental_price' => fake()->numberBetween(500000, 3000000),
            'status' => fake()->randomElement(['waiting_payment', 'paid', 'confirmed', 'checked_in', 'expired', 'cancelled']),
            'created_by' => User::factory(),
        ];
    }
}
