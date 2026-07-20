<?php

namespace Database\Factories;

use App\Models\ProspectiveTenant;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProspectiveTenantFactory extends Factory
{
    protected $model = ProspectiveTenant::class;

    public function definition(): array
    {
        return [
            'property_id' => \App\Models\Property::factory(),
            'name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->email(),
            'status' => fake()->randomElement(['new', 'contacted', 'survey', 'reserved', 'converted', 'cancelled', 'inactive']),
            'source' => fake()->randomElement(['walk_in', 'referral', 'online', 'social_media', 'agent']),
        ];
    }
}
