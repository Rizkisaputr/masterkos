<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArrearTest extends TestCase
{
    use RefreshDatabase;

    public function test_arrear_page_can_be_opened(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('superadmin');

        $this->actingAs($user)->get(route('arrears.index'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('Arrears/Index')->has('arrears')->has('summary'));
    }
}
