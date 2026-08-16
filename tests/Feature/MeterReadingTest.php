<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeterReadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('superadmin');
        $this->actingAs($user);
    }

    public function test_meter_reading_pages_can_be_opened(): void
    {
        $this->get(route('meter-readings.index'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('MeterReadings/Index'));

        $this->get(route('meter-readings.create'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('MeterReadings/Create'));
    }
}
