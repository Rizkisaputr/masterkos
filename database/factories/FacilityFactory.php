<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $types = ['room', 'public', 'service'];

        return [
            'company_id' => fn () => app(\App\Services\CompanyContext::class)->current()?->id ?? Company::factory(),
            'code' => fake()->unique()->regexify('FAC-[0-9]{3}'),
            'name' => fake()->word(),
            'facility_type' => fake()->randomElement($types),
            'description' => fake()->sentence(),
            'additional_cost' => fake()->randomFloat(2, 0, 500000),
            'is_active' => true,
        ];
    }
}
