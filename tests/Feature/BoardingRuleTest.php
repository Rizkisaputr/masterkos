<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class BoardingRuleTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;
    public function test_boarding_rule_pages_can_be_opened(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
        $this->get(route('boarding-rules.index'))->assertSuccessful()->assertInertia(fn($page)=>$page->component('BoardingRules/Index'));
        $this->get(route('boarding-rules.create'))->assertSuccessful()->assertInertia(fn($page)=>$page->component('BoardingRules/Create'));
    }
}
