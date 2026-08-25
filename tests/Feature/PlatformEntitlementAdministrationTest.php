<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\Property;
use App\Models\User;
use App\Services\EffectiveFeatureService;
use App\Support\CompanyPermissionTeamResolver;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlatformEntitlementAdministrationTest extends TestCase
{
    use RefreshDatabase;

    private User $platformAdmin;
    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SaasFeaturePlanSeeder::class]);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $this->platformAdmin = User::factory()->create();
        $this->platformAdmin->assignRole('superadmin');
        $this->company = Company::factory()->create(['name' => 'Jumono', 'owner_name' => 'Rizki']);
        $this->assignPlan('basic');
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_platform_admin_can_list_search_filter_and_view_company_detail_without_company_context(): void
    {
        Property::factory()->create(['company_id' => $this->company->id]);
        CompanyUser::create(['company_id' => $this->company->id, 'user_id' => User::factory()->create()->id, 'membership_type' => 'customer', 'status' => 'active']);

        $this->actingAs($this->platformAdmin)->get(route('platform.companies.index', ['search' => 'Rizki', 'status' => 'active', 'plan_id' => Plan::where('key', 'basic')->value('id')]))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Platform/Companies/Index')->has('companies.data', 1)->where('companies.data.0.name', 'Jumono')->where('companies.data.0.properties_count', 1));

        $this->get(route('platform.companies.show', $this->company))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Platform/Companies/Show')->where('company.name', 'Jumono')->where('company.plan_assignment.plan.key', 'basic')->has('features')->has('company.memberships', 1));
    }

    public function test_company_detail_includes_soft_deleted_membership_user_identity(): void
    {
        $user = User::factory()->create();
        CompanyUser::create(['company_id' => $this->company->id, 'user_id' => $user->id, 'membership_type' => 'customer', 'status' => 'revoked']);
        $user->delete();

        $this->actingAs($this->platformAdmin)->get(route('platform.companies.show', $this->company))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('company.memberships', 1)
                ->where('company.memberships.0.user.name', $user->name)
                ->where('company.memberships.0.user.email', $user->email));
    }

    public function test_platform_admin_without_company_logs_in_to_platform_companies(): void
    {
        $this->post(route('login'), ['email' => $this->platformAdmin->email, 'password' => 'password'])
            ->assertRedirect(route('platform.companies.index'));
        $this->assertAuthenticatedAs($this->platformAdmin);
        $this->get(route('platform.companies.index'))->assertOk();
    }

    public function test_platform_admin_with_company_context_keeps_platform_navigation_flag(): void
    {
        CompanyUser::create([
            'company_id' => $this->company->id,
            'user_id' => $this->platformAdmin->id,
            'membership_type' => 'operator',
            'status' => 'active',
            'is_default' => true,
        ]);

        setPermissionsTeamId($this->company->id);
        $this->platformAdmin->assignRole('admin');
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);

        $this->actingAs($this->platformAdmin)->withSession(['current_company_id' => $this->company->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.current_company.id', $this->company->id)
                ->where('auth.user.is_platform_super_admin', true));

        $this->get(route('platform.companies.index'))->assertOk();
    }

    public function test_platform_admin_can_create_company_with_owner_and_initial_plan(): void
    {
        $owner = User::factory()->create(['name' => 'Owner Baru']);
        $basic = Plan::where('key', 'basic')->firstOrFail();

        $this->actingAs($this->platformAdmin)->get(route('platform.companies.create'))
            ->assertOk()->assertInertia(fn (Assert $page) => $page->component('Platform/Companies/Create')->has('plans')->has('users'));

        $response = $this->post(route('platform.companies.store'), [
            'name' => 'Company Baru',
            'code' => 'NEW-001',
            'slug' => 'company-baru',
            'status' => 'active',
            'email' => 'company-baru@kosmanager.test',
            'owner_user_id' => $owner->id,
            'plan_id' => $basic->id,
        ]);

        $company = Company::where('code', 'NEW-001')->firstOrFail();
        $response->assertRedirect(route('platform.companies.show', $company))->assertSessionHas('success');
        $this->assertDatabaseHas('company_users', ['company_id' => $company->id, 'user_id' => $owner->id, 'membership_type' => 'customer', 'status' => 'active', 'is_default' => true]);
        $this->assertDatabaseHas('company_plan_assignments', ['company_id' => $company->id, 'plan_id' => $basic->id, 'status' => 'active']);

        setPermissionsTeamId($company->id);
        $owner->unsetRelation('roles');
        $this->assertTrue($owner->hasRole('owner'));
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $owner->unsetRelation('roles');
        $this->assertFalse($owner->hasRole('superadmin'));
    }

    public function test_company_creation_validates_unique_identity_owner_and_plan(): void
    {
        $this->actingAs($this->platformAdmin)->post(route('platform.companies.store'), [
            'name' => 'Invalid Company',
            'code' => $this->company->code,
            'slug' => $this->company->slug,
            'status' => 'unknown',
            'owner_user_id' => 999999,
            'plan_id' => 999999,
        ])->assertSessionHasErrors(['code', 'slug', 'status', 'owner_user_id', 'plan_id']);

        $this->assertDatabaseMissing('companies', ['name' => 'Invalid Company']);
    }

    public function test_customer_and_direct_url_cannot_access_platform_company_management(): void
    {
        $customer = User::factory()->create();
        CompanyUser::create(['company_id' => $this->company->id, 'user_id' => $customer->id, 'membership_type' => 'customer', 'status' => 'active', 'is_default' => true]);
        setPermissionsTeamId($this->company->id);
        $customer->assignRole('owner');
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);

        $this->actingAs($customer)->get(route('platform.companies.index'))->assertForbidden();
        $this->get(route('platform.companies.create'))->assertForbidden();
        $this->post(route('platform.companies.store'), [])->assertForbidden();
        $this->get(route('platform.companies.show', $this->company))->assertForbidden();
        $this->assertFalse($customer->isPlatformSuperAdmin());
    }

    public function test_basic_and_premium_assignment_remains_single_and_changes_effective_features(): void
    {
        $this->actingAs($this->platformAdmin);
        $premium = Plan::where('key', 'premium')->firstOrFail();
        $basic = Plan::where('key', 'basic')->firstOrFail();

        $this->put(route('platform.companies.plan.update', $this->company), ['plan_id' => $premium->id, 'starts_at' => now()->toDateString()])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, CompanyPlanAssignment::where('company_id', $this->company->id)->count());
        $this->assertTrue(app(EffectiveFeatureService::class)->getEnabledFeaturesFor($this->company)->contains('inventory'));

        $this->put(route('platform.companies.plan.update', $this->company), ['plan_id' => $basic->id])->assertRedirect();
        $this->assertSame(1, CompanyPlanAssignment::where('company_id', $this->company->id)->count());
        $this->assertFalse(app(EffectiveFeatureService::class)->getEnabledFeaturesFor($this->company)->contains('inventory'));
    }

    public function test_feature_override_on_off_remove_and_effective_resolver(): void
    {
        $this->actingAs($this->platformAdmin);
        $inventory = Feature::where('key', 'inventory')->firstOrFail();
        $url = route('platform.companies.feature-overrides.update', $this->company);

        $this->put($url, ['feature_id' => $inventory->id, 'enabled' => true])->assertRedirect()->assertSessionHas('success');
        $this->assertTrue(app(EffectiveFeatureService::class)->getEnabledFeaturesFor($this->company)->contains('inventory'));

        $this->put($url, ['feature_id' => $inventory->id, 'enabled' => false])->assertRedirect();
        $this->assertFalse(app(EffectiveFeatureService::class)->getEnabledFeaturesFor($this->company)->contains('inventory'));

        $this->delete(route('platform.companies.feature-overrides.destroy', [$this->company, $inventory]))->assertRedirect();
        $this->assertDatabaseMissing('company_feature_overrides', ['company_id' => $this->company->id, 'feature_id' => $inventory->id]);
    }

    public function test_override_on_rejects_missing_dependencies_without_partial_state(): void
    {
        $feature = Feature::where('key', 'financial_reports')->firstOrFail();
        $this->actingAs($this->platformAdmin)->put(route('platform.companies.feature-overrides.update', $this->company), ['feature_id' => $feature->id, 'enabled' => true])
            ->assertSessionHasErrors('enabled');
        $this->assertDatabaseMissing('company_feature_overrides', ['company_id' => $this->company->id, 'feature_id' => $feature->id]);
    }

    public function test_suspended_and_inactive_company_never_receive_effective_features(): void
    {
        foreach (['suspended', 'inactive'] as $status) {
            $this->company->update(['status' => $status]);
            $this->assertTrue(app(EffectiveFeatureService::class)->getEnabledFeaturesFor($this->company)->isEmpty());
        }
    }

    public function test_platform_admin_can_add_customer_and_operator_without_platform_role(): void
    {
        $this->actingAs($this->platformAdmin);
        $customer = User::factory()->create();
        $operator = User::factory()->create();
        $url = route('platform.companies.memberships.store', $this->company);

        $this->post($url, ['user_id' => $customer->id, 'membership_type' => 'customer', 'is_default' => true])->assertRedirect();
        $this->post($url, ['user_id' => $operator->id, 'membership_type' => 'operator'])->assertRedirect();
        $this->assertDatabaseHas('company_users', ['company_id' => $this->company->id, 'user_id' => $customer->id, 'membership_type' => 'customer', 'status' => 'active', 'is_default' => true]);
        $this->assertDatabaseHas('company_users', ['company_id' => $this->company->id, 'user_id' => $operator->id, 'membership_type' => 'operator']);
        $this->assertFalse($customer->isPlatformSuperAdmin());
        $this->assertFalse($operator->isPlatformSuperAdmin());
    }

    public function test_membership_can_change_type_suspend_revoke_and_set_default(): void
    {
        $user = User::factory()->create();
        $membership = CompanyUser::create(['company_id' => $this->company->id, 'user_id' => $user->id, 'membership_type' => 'customer', 'status' => 'active']);
        $url = route('platform.companies.memberships.update', [$this->company, $membership]);
        $this->actingAs($this->platformAdmin)->put($url, ['membership_type' => 'operator', 'status' => 'suspended', 'is_default' => false])->assertRedirect();
        $this->assertDatabaseHas('company_users', ['id' => $membership->id, 'membership_type' => 'operator', 'status' => 'suspended']);
        $this->put($url, ['membership_type' => 'operator', 'status' => 'active', 'is_default' => true])->assertRedirect();
        $this->assertDatabaseHas('company_users', ['id' => $membership->id, 'status' => 'active', 'is_default' => true]);
        $this->put($url, ['membership_type' => 'operator', 'status' => 'revoked', 'is_default' => false])->assertRedirect();
        $this->assertNotNull($membership->fresh()->revoked_at);
    }

    public function test_membership_route_rejects_cross_company_id_and_customer_cannot_assign_membership(): void
    {
        $other = Company::factory()->create();
        $membership = CompanyUser::create(['company_id' => $other->id, 'user_id' => User::factory()->create()->id, 'membership_type' => 'customer', 'status' => 'active']);
        $this->actingAs($this->platformAdmin)->put(route('platform.companies.memberships.update', [$this->company, $membership]), ['membership_type' => 'operator', 'status' => 'active'])->assertNotFound();

        $customer = User::factory()->create();
        CompanyUser::create(['company_id' => $this->company->id, 'user_id' => $customer->id, 'membership_type' => 'customer', 'status' => 'active']);
        $this->actingAs($customer)->post(route('platform.companies.memberships.store', $this->company), ['user_id' => User::factory()->create()->id, 'membership_type' => 'operator'])->assertForbidden();
    }

    public function test_platform_entitlement_access_does_not_bypass_business_company_context(): void
    {
        $this->actingAs($this->platformAdmin)->get(route('platform.companies.index'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('platform.companies.index'));
        $this->assertAuthenticatedAs($this->platformAdmin);
    }

    private function assignPlan(string $key): void
    {
        CompanyPlanAssignment::create(['company_id' => $this->company->id, 'plan_id' => Plan::where('key', $key)->value('id'), 'status' => 'active', 'starts_at' => now()]);
    }
}
