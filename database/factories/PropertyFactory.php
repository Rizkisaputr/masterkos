<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Property;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => fn () => app(\App\Services\CompanyContext::class)->current()?->id ?? Company::factory(),
            'code' => fake()->unique()->regexify('KOS-[0-9]{3}'),
            'name' => fake()->company(),
            'slug' => fake()->slug(),
            'address' => fake()->streetAddress(),
            'province' => fake()->state(),
            'city' => fake()->city(),
            'district' => fake()->streetSuffix(),
            'village' => fake()->streetName(),
            'postal_code' => fake()->postcode(),
            'latitude' => fake()->latitude(-8.5, -6.5),
            'longitude' => fake()->longitude(110.5, 114.5),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->companyEmail(),
            'manager_name' => fake()->name(),
            'description' => fake()->sentence(),
            'cover_image' => null,
            'is_active' => true,
        ];
    }
}
