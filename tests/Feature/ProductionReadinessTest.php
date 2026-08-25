<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_boots_without_exposing_configuration(): void
    {
        $this->get('/up')
            ->assertOk()
            ->assertDontSee('DB_PASSWORD')
            ->assertDontSee(base_path());
    }

    public function test_production_seeder_creates_only_required_system_registry(): void
    {
        $this->seed(ProductionSeeder::class);

        $this->assertGreaterThan(0, Permission::count());
        $this->assertGreaterThan(0, Feature::count());
        $this->assertDatabaseHas('plans', ['key' => 'basic']);
        $this->assertDatabaseHas('plans', ['key' => 'premium']);
        $this->assertSame(0, User::count());
        $this->assertSame(0, Company::count());
    }

    public function test_internal_tenant_login_does_not_attempt_public_mail_delivery(): void
    {
        Notification::fake();
        config(['tenant_portal.login_domain' => 'tenant.masterkos']);
        User::factory()->create(['email' => 'annisa.wk001@tenant.masterkos']);

        $this->post(route('password.email'), ['email' => 'annisa.wk001@tenant.masterkos'])
            ->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'annisa.wk001@tenant.masterkos']);
    }

    public function test_public_registration_remains_disabled_and_platform_bootstrap_command_is_registered(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->assertArrayHasKey('platform-admin:create', \Artisan::all());
    }
}
