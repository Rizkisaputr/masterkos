<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\Property;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\TenantDocument;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\TenantPortalAccountService;
use App\Services\TenantPortalContext;
use App\Services\TenantPortalRecordService;
use App\Support\CompanyPermissionTeamResolver;
use App\Support\TenantPortalPermissions;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Database\Seeders\TenantPortalRoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenantPortalFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SaasFeaturePlanSeeder::class);
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_linked_active_tenant_without_company_membership_can_resolve_portal_context(): void
    {
        [$user, $tenant, $company] = $this->portalTenant('premium');

        $this->assertFalse($user->companyMemberships()->exists());
        $this->actingAs($user)->get(route('tenant-portal.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('TenantPortal/Dashboard')
                ->where('tenant.id', $tenant->id)
                ->where('auth.current_company.id', $company->id)
                ->where('auth.user.all_permissions', fn ($permissions) => $permissions->contains('tenant.bill.view')
                    && ! $permissions->contains('view bills')));
    }

    public function test_tenant_without_user_and_user_without_tenant_cannot_enter_portal(): void
    {
        $company = $this->companyWithPlan('premium');
        Tenant::factory()->create(['company_id' => $company->id, 'portal_access_status' => 'active']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('tenant-portal.dashboard'))->assertForbidden();
    }

    public function test_pending_and_deactivated_are_denied_while_active_is_allowed(): void
    {
        foreach (['pending' => 403, 'deactivated' => 403, 'active' => 200] as $status => $expected) {
            [$user] = $this->portalTenant('premium', $status);
            $this->actingAs($user)->get(route('tenant-portal.dashboard'))->assertStatus($expected);
            auth()->logout();
        }
    }

    public function test_suspended_company_and_inactive_user_are_denied(): void
    {
        [$user, , $company] = $this->portalTenant('premium');
        $company->update(['status' => CompanyStatus::Suspended]);
        $this->actingAs($user)->get(route('tenant-portal.dashboard'))->assertForbidden();

        $company->update(['status' => CompanyStatus::Active]);
        $user->update(['is_active' => false]);
        $this->actingAs($user)->get(route('tenant-portal.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_premium_enables_portal_basic_denies_and_basic_override_enables_it(): void
    {
        [$premiumUser] = $this->portalTenant('premium');
        $this->actingAs($premiumUser)->get(route('tenant-portal.dashboard'))->assertOk();

        [$basicUser, , $basicCompany] = $this->portalTenant('basic');
        $this->actingAs($basicUser)->get(route('tenant-portal.dashboard'))->assertForbidden();

        CompanyFeatureOverride::create([
            'company_id' => $basicCompany->id,
            'feature_id' => Feature::where('key', 'tenant_portal')->value('id'),
            'enabled' => true,
        ]);
        $this->actingAs($basicUser)->get(route('tenant-portal.dashboard'))->assertOk();

        CompanyFeatureOverride::updateOrCreate([
            'company_id' => $basicCompany->id,
            'feature_id' => Feature::where('key', 'tenant_portal')->value('id'),
        ], ['enabled' => false]);
        $this->actingAs($basicUser)->get(route('tenant-portal.dashboard'))->assertForbidden();
    }

    public function test_safe_tenant_role_contains_only_approved_portal_permissions(): void
    {
        $company = $this->companyWithPlan('premium');
        $this->seed(TenantPortalRoleSeeder::class);

        $role = Role::where('company_id', $company->id)->where('name', 'tenant')->firstOrFail();
        $this->assertEqualsCanonicalizing(TenantPortalPermissions::ALL, $role->permissions->pluck('name')->all());
        $this->assertFalse($role->hasPermissionTo('view tenants'));
        $this->assertFalse($role->hasPermissionTo('view bills'));
        $this->assertFalse($role->hasPermissionTo('view deposits'));
        $this->assertNotContains('tenant.deposit.view', TenantPortalPermissions::ALL);
    }

    public function test_login_redirects_tenant_to_saya_and_logout_remains_normal(): void
    {
        [$user] = $this->portalTenant('premium');
        $user->update(['email' => 'tenant.portal@example.test', 'password' => 'password']);

        $this->post(route('login'), [
            'email' => 'tenant.portal@example.test',
            'password' => 'password',
        ])->assertRedirect(route('tenant-portal.dashboard'));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tenant_direct_admin_url_is_rejected_without_company_membership(): void
    {
        [$user] = $this->portalTenant('premium');

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_owner_operator_and_platform_login_flows_do_not_regress(): void
    {
        foreach (['owner', 'operator'] as $type) {
            $company = $this->companyWithPlan('premium');
            $user = User::factory()->create(['email' => $type.'@example.test', 'password' => 'password']);
            CompanyUser::create([
                'company_id' => $company->id, 'user_id' => $user->id,
                'membership_type' => $type === 'owner' ? 'customer' : 'operator',
                'status' => 'active', 'is_default' => true,
            ]);

            $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route('dashboard'));
            auth()->logout();
        }

        $platform = User::factory()->create(['email' => 'platform@example.test', 'password' => 'password']);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $platform->assignRole('superadmin');
        $this->post(route('login'), ['email' => $platform->email, 'password' => 'password'])
            ->assertRedirect(route('platform.companies.index'));
    }

    public function test_tenant_a_cannot_resolve_tenant_b_document(): void
    {
        [$userA, $tenantA] = $this->portalTenant('premium');
        $tenantB = Tenant::factory()->create(['company_id' => $tenantA->company_id]);
        $documentB = TenantDocument::factory()->create(['tenant_id' => $tenantB->id]);

        app(TenantPortalContext::class)->resolve($userA);
        $this->expectException(ModelNotFoundException::class);
        app(TenantPortalRecordService::class)->document($documentB->id);
    }

    public function test_historical_move_in_rules_reject_fake_or_missing_dates(): void
    {
        $company = $this->companyWithPlan('premium');
        $admin = User::factory()->create();
        CompanyUser::create(['company_id' => $company->id, 'user_id' => $admin->id, 'membership_type' => 'customer', 'status' => 'active', 'is_default' => true]);
        app(CompanyContext::class)->set($admin, $company);
        $property = Property::factory()->create(['company_id' => $company->id]);
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $company->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'building_id' => $building->id, 'floor_id' => $floor->id, 'room_type_id' => $roomType->id]);
        $rules = (new \App\Http\Requests\Tenant\StoreTenantRequest())->rules();
        $base = ['name' => 'Penghuni', 'phone' => '08123456789', 'status' => 'active', 'property_id' => $property->id, 'room_id' => $room->id];

        $unknown = Validator::make($base + [
            'historical_move_in_date_precision' => 'unknown',
            'historical_move_in_date' => '2020-01-01',
        ], $rules);
        $this->assertTrue($unknown->fails());

        foreach (['actual', 'estimated'] as $precision) {
            $missing = Validator::make($base + ['historical_move_in_date_precision' => $precision], $rules);
            $this->assertTrue($missing->fails());

            $valid = Validator::make($base + [
                'historical_move_in_date_precision' => $precision,
                'historical_move_in_date' => '2020-01-01',
            ], $rules);
            $this->assertFalse($valid->errors()->has('historical_move_in_date'));
        }
    }

    public function test_company_timezone_database_default_and_validation_are_correct(): void
    {
        $companyId = DB::table('companies')->insertGetId([
            'code' => 'TZ-DEFAULT', 'name' => 'Timezone Default', 'slug' => 'timezone-default',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertSame('Asia/Jakarta', Company::findOrFail($companyId)->timezone);

        $rules = (new \App\Http\Requests\Platform\StoreCompanyRequest())->rules();
        $this->assertTrue(Validator::make(['timezone' => 'Invalid/Timezone'], ['timezone' => $rules['timezone']])->fails());
        $this->assertFalse(Validator::make(['timezone' => 'Asia/Jakarta'], ['timezone' => $rules['timezone']])->fails());
    }

    public function test_account_link_service_is_transactional_safe_and_audited(): void
    {
        $company = $this->companyWithPlan('premium');
        $admin = User::factory()->create();
        CompanyUser::create([
            'company_id' => $company->id, 'user_id' => $admin->id,
            'membership_type' => 'customer', 'status' => 'active', 'is_default' => true,
        ]);
        $tenant = Tenant::factory()->create(['company_id' => $company->id]);
        $portalUser = User::factory()->create();
        $this->seed(TenantPortalRoleSeeder::class);
        $property = Property::factory()->create(['company_id' => $company->id]);
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $company->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'building_id' => $building->id, 'floor_id' => $floor->id, 'room_type_id' => $roomType->id]);
        RentalContract::factory()->create([
            'tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_id' => $room->id,
            'status' => 'active', 'rental_price' => 1000000, 'rental_cycle' => 'monthly',
            'billing_anchor_date' => '2026-09-05', 'billing_interval_months' => 1, 'next_due_date' => '2026-09-05',
        ]);

        $this->actingAs($admin)->withSession([CompanyContext::SESSION_KEY => $company->id]);
        app(CompanyContext::class)->set($admin, $company);
        $linked = app(TenantPortalAccountService::class)->linkAndActivate($tenant, $portalUser);

        $this->assertSame($portalUser->id, $linked->user_id);
        $this->assertSame('active', $linked->portal_access_status->value);
        $this->assertNotNull($linked->portal_activated_at);
        $this->assertFalse($portalUser->companyMemberships()->exists());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'portal_account_linked', 'module' => 'tenants', 'record_id' => $tenant->id,
        ]);

        setPermissionsTeamId($company->id);
        $this->assertTrue($portalUser->fresh()->hasRole('tenant'));
    }

    private function portalTenant(string $plan, string $status = 'active'): array
    {
        $company = $this->companyWithPlan($plan);
        $user = User::factory()->create();
        $tenant = Tenant::factory()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'portal_access_status' => $status,
            'portal_activated_at' => $status === 'active' ? now() : null,
        ]);

        $this->seed(TenantPortalRoleSeeder::class);
        $role = Role::where('company_id', $company->id)->where('name', 'tenant')->firstOrFail();
        setPermissionsTeamId($company->id);
        $user->assignRole($role);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);

        return [$user, $tenant, $company];
    }

    private function companyWithPlan(string $plan): Company
    {
        $company = Company::factory()->create();
        CompanyPlanAssignment::create([
            'company_id' => $company->id,
            'plan_id' => Plan::where('key', $plan)->value('id'),
            'status' => 'active',
            'starts_at' => now(),
        ]);

        return $company;
    }
}
