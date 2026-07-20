<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $genders = ['male', 'female'];
        $statuses = ['incoming', 'active'];

        return [
            'user_id' => null,
            'tenant_number' => fake()->unique()->regexify('TN-[0-9]{5}'),
            'name' => fake()->name('id_ID'),
            'identity_number' => fake()->numerify('################'),
            'identity_card_image' => null,
            'profile_photo' => null,
            'birth_place' => fake()->city(),
            'birth_date' => fake()->date('Y-m-d', '2002-12-31'),
            'gender' => fake()->randomElement($genders),
            'origin_address' => fake()->address(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'occupation' => fake()->jobTitle(),
            'institution' => fake()->company(),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->phoneNumber(),
            'vehicle_number' => fake()->regexify('[A-Z]{1,2} [0-9]{1,4} [A-Z]{1,3}'),
            'vehicle_image' => null,
            'status' => fake()->randomElement($statuses),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
