<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoardingRuleTest extends TestCase
{
    use RefreshDatabase;
    public function test_boarding_rule_pages_can_be_opened(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user=User::factory()->create(); $user->assignRole('superadmin'); $this->actingAs($user);
        $this->get(route('boarding-rules.index'))->assertSuccessful()->assertInertia(fn($page)=>$page->component('BoardingRules/Index'));
        $this->get(route('boarding-rules.create'))->assertSuccessful()->assertInertia(fn($page)=>$page->component('BoardingRules/Create'));
    }
}
