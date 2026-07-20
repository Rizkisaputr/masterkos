<?php

namespace Database\Factories;

use App\Models\MaintenanceRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['plumbing', 'electrical', 'furniture', 'ac', 'building', 'cleaning', 'other'];
        $priorities = ['low', 'medium', 'high', 'urgent'];

        return [
            'request_number' => fake()->unique()->regexify('MTN-[0-9]{5}'),
            'property_id' => \App\Models\Property::factory(),
            'room_id' => null,
            'tenant_id' => null,
            'category' => fake()->randomElement($categories),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'priority' => fake()->randomElement($priorities),
            'status' => 'reported',
            'reported_at' => fake()->dateTimeThisMonth(),
            'scheduled_at' => null,
            'started_at' => null,
            'completed_at' => null,
            'assigned_to' => null,
            'estimated_cost' => fake()->optional()->randomFloat(2, 50000, 2000000),
            'actual_cost' => null,
            'resolution' => null,
            'created_by' => \App\Models\User::factory(),
        ];
    }
}
