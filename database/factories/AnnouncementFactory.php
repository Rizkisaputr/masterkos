<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        return [
            'company_id' => fn()=>app(\App\Services\CompanyContext::class)->current()?->id ?? \App\Models\Company::factory(),
            'title' => fake()->sentence(),
            'content' => fake()->paragraphs(3, true),
            'target_type' => 'all',
            'is_active' => true,
            'published_at' => now(),
            'created_by' => User::factory(),
        ];
    }
}
