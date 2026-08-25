<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Feature;
use App\Models\Floor;
use App\Models\Plan;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CompanyContext;
use App\Support\CompanyPermissionTeamResolver;
use App\Support\TenantPortalPermissions;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManualTenantOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SaasFeaturePlanSeeder::class]);
        Notification::fake();
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_actual_http_flow_creates_tenant_contract_and_new_portal_account(): void
    {
        $data = $this->adminContext();
        $email = 'manual.'.uniqid().'@example.test';

        $response = $this->post(route('tenants.store'), [
            'name' => 'Tenant Test Manual', 'email' => $email, 'phone' => '081234567890',
            'status' => 'active', 'historical_move_in_date_precision' => 'unknown',
            'historical_move_in_date' => '1999-01-01', 'property_id' => $data['property']->id, 'room_id' => $data['room']->id,
        ]);
        $tenant = Tenant::where('email', $email)->firstOrFail();
        $response->assertRedirect(route('rental-contracts.create', ['tenant_id' => $tenant->id, 'property_id' => $data['property']->id, 'room_id' => $data['room']->id, 'onboarding' => 1]));
        $this->assertNull($tenant->historical_move_in_date);

        $this->post(route('rental-contracts.store'), $this->contractPayload($tenant, $data) + ['onboarding' => true])
            ->assertRedirect(route('tenants.show', $tenant));

        $this->post(route('tenants.portal.activate', $tenant), ['email' => $email])
            ->assertRedirect()->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('active', $tenant->portal_access_status->value);
        $this->assertNotNull($tenant->user_id);
        $this->assertDatabaseMissing('company_users', ['user_id' => $tenant->user_id]);
        setPermissionsTeamId($data['company']->id);
        $role = Role::where('company_id', $data['company']->id)->where('name', TenantPortalPermissions::ROLE)->firstOrFail();
        $this->assertEqualsCanonicalizing(TenantPortalPermissions::ALL, $role->permissions->pluck('name')->all());
        $this->assertTrue($tenant->user->hasRole($role));
        $this->assertMatchesRegularExpression('/^tenant\.[a-z0-9]+001@tenant\.masterkos$/', $tenant->user->email);
        $this->assertSame($email, $tenant->email);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $tenant->user->email]);
        $this->assertTrue(Hash::check(session('portal_access.initial_password'), $tenant->user->password));
        Notification::assertNothingSent();
    }

    public function test_activation_links_existing_user_and_rejects_user_linked_to_another_tenant(): void
    {
        $data = $this->adminContext();
        $tenant = $this->readyTenant($data);
        $existing = User::factory()->create(['email' => 'existing@example.test', 'is_active' => true]);

        app(\App\Services\TenantPortalAccountService::class)->activate($tenant, $existing->email);
        $this->assertSame($existing->id, $tenant->fresh()->user_id);

        $other = $this->readyTenant($data);
        try {
            app(\App\Services\TenantPortalAccountService::class)->activate($other, $existing->email);
            $this->fail('Existing linked account should be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
        }
        $this->assertNull($other->fresh()->user_id);
        $this->assertSame(1, User::where('email', $existing->email)->count());
    }

    public function test_readiness_feature_and_company_isolation_block_activation(): void
    {
        $data = $this->adminContext();
        $incomplete = Tenant::factory()->create(['company_id' => $data['company']->id, 'email' => 'incomplete@example.test']);
        $this->post(route('tenants.portal.activate', $incomplete), ['email' => $incomplete->email])->assertSessionHasErrors('portal');

        $ready = $this->readyTenant($data);
        CompanyFeatureOverride::create(['company_id' => $data['company']->id, 'feature_id' => Feature::where('key', 'tenant_portal')->value('id'), 'enabled' => false]);
        $this->post(route('tenants.portal.activate', $ready), ['email' => 'feature-off@example.test'])->assertSessionHasErrors('portal');

        $other = Company::factory()->create();
        $foreign = Tenant::factory()->create(['company_id' => $other->id]);
        $this->post(route('tenants.portal.activate', $foreign), ['email' => 'foreign@example.test'])->assertNotFound();
    }

    public function test_reset_password_deactivate_reactivate_and_tenant_login_lifecycle(): void
    {
        $data = $this->adminContext();
        $tenant = $this->readyTenant($data);
        $this->post(route('tenants.portal.activate', $tenant))->assertSessionHasNoErrors();
        $email = $tenant->fresh()->user->email;
        $this->post(route('tenants.portal.reset-password', $tenant))->assertSessionHasNoErrors();
        $password = session('portal_access.initial_password');
        $this->assertTrue(Hash::check($password, $tenant->fresh()->user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $email]);
        Notification::assertNothingSent();

        $this->post(route('tenants.portal.deactivate', $tenant))->assertSessionHasNoErrors();
        $portalUser = $tenant->fresh()->user;
        $this->actingAs($portalUser)->get(route('tenant-portal.dashboard'))->assertForbidden();

        $this->actingAs($data['admin'])->withSession([CompanyContext::SESSION_KEY => $data['company']->id])
            ->post(route('tenants.portal.reactivate', $tenant))->assertSessionHasNoErrors();
        auth()->logout();
        $this->post(route('login'), ['email' => $email, 'password' => $password])->assertRedirect(route('tenant-portal.dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    private function adminContext(): array
    {
        $company = Company::factory()->create();
        CompanyPlanAssignment::create(['company_id' => $company->id, 'plan_id' => Plan::where('key', 'premium')->value('id'), 'status' => 'active', 'starts_at' => now()]);
        $admin = User::factory()->create();
        CompanyUser::create(['company_id' => $company->id, 'user_id' => $admin->id, 'membership_type' => 'customer', 'status' => 'active', 'is_default' => true]);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $admin->assignRole('superadmin');
        $property = Property::factory()->create(['company_id' => $company->id]);
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $company->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'building_id' => $building->id, 'floor_id' => $floor->id, 'room_type_id' => $roomType->id, 'status' => 'available']);
        $this->actingAs($admin)->withSession([CompanyContext::SESSION_KEY => $company->id]);
        app(CompanyContext::class)->set($admin, $company);
        return compact('company', 'admin', 'property', 'room');
    }

    private function readyTenant(array $data): Tenant
    {
        $tenant = Tenant::factory()->create(['company_id' => $data['company']->id, 'phone' => '08123456789', 'email' => 'tenant.'.uniqid().'@example.test']);
        RentalContract::factory()->create($this->contractPayload($tenant, $data));
        return $tenant;
    }

    private function contractPayload(Tenant $tenant, array $data): array
    {
        return [
            'tenant_id' => $tenant->id, 'property_id' => $data['property']->id, 'room_id' => $data['room']->id,
            'start_date' => '2026-09-01', 'end_date' => '2027-08-31', 'rental_cycle' => 'monthly',
            'rental_duration' => 12, 'rental_price' => 1000000, 'billing_anchor_date' => '2026-09-05',
            'billing_interval_months' => 1, 'next_due_date' => '2026-09-05', 'status' => 'active',
            'late_fee_type' => 'fixed', 'late_fee_amount' => 0,
        ];
    }
}
