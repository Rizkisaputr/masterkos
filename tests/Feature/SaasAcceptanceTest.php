<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Feature;
use App\Models\Inventory;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SaasAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $platform;
    private User $ownerA;
    private User $ownerB;
    private User $operator;
    private User $switcher;
    private Company $companyA;
    private Company $companyB;
    private array $dataA;
    private array $dataB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SaasFeaturePlanSeeder::class]);
        $this->platform = $this->user('platform.acceptance@kosmanager.test');
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $this->platform->assignRole('superadmin');

        $this->companyA = Company::factory()->create(['name' => 'Acceptance Jumono', 'code' => 'ACC-JUMONO']);
        $this->companyB = Company::factory()->create(['name' => 'Acceptance Budi', 'code' => 'ACC-BUDI']);
        $this->ownerA = $this->user('owner.a@kosmanager.test');
        $this->ownerB = $this->user('owner.b@kosmanager.test');
        $this->operator = $this->user('operator.acceptance@kosmanager.test');
        $this->switcher = $this->user('switcher.acceptance@kosmanager.test');

        $this->membership($this->companyA, $this->ownerA, 'customer', true, 'owner');
        $this->membership($this->companyB, $this->ownerB, 'customer', true, 'owner');
        $this->membership($this->companyA, $this->operator, 'operator', true, 'admin');
        $this->membership($this->companyA, $this->switcher, 'customer', true, 'owner');
        $this->membership($this->companyB, $this->switcher, 'customer', false, 'owner');
        $this->assignPlan($this->companyA, 'basic');
        $this->assignPlan($this->companyB, 'premium');
        $this->dataA = $this->dataset($this->companyA, 'JUMONO');
        $this->dataB = $this->dataset($this->companyB, 'BUDI');
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_platform_admin_manages_both_companies_entitlement_and_membership_over_http(): void
    {
        $this->login($this->platform)->assertRedirect(route('platform.companies.index'));
        $this->get(route('dashboard'))->assertRedirect(route('platform.companies.index'));
        $this->get(route('platform.companies.index'))->assertOk()->assertSee('Acceptance Jumono')->assertSee('Acceptance Budi');
        $featureCount = Feature::query()->count();
        $this->get(route('platform.companies.show', $this->companyA))->assertOk()->assertInertia(fn (Assert $page) => $page->where('company.plan_assignment.plan.key', 'basic')->has('features', $featureCount));

        $premium = Plan::where('key', 'premium')->firstOrFail();
        $this->put(route('platform.companies.plan.update', $this->companyA), ['plan_id' => $premium->id])->assertRedirect();
        $this->assertSame(1, CompanyPlanAssignment::where('company_id', $this->companyA->id)->count());
        $newOperator = $this->user('new.operator@kosmanager.test');
        $this->post(route('platform.companies.memberships.store', $this->companyA), ['user_id' => $newOperator->id, 'membership_type' => 'operator'])->assertRedirect();
        $this->assertDatabaseHas('company_users', ['company_id' => $this->companyA->id, 'user_id' => $newOperator->id, 'membership_type' => 'operator']);
    }

    public function test_basic_customer_has_basic_features_and_premium_direct_url_is_denied(): void
    {
        $this->login($this->ownerA)->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.current_company.id', $this->companyA->id)
            ->where('features', fn ($features) => $features->contains('rooms') && $features->contains('tenants') && ! $features->contains('inventory')));
        $this->get(route('inventories.index'))->assertForbidden();
        $this->get(route('properties.index'))->assertSee('Property JUMONO')->assertDontSee('Property BUDI');
    }

    public function test_basic_custom_inventory_override_appears_then_remove_returns_to_plan(): void
    {
        $inventory = Feature::where('key', 'inventory')->firstOrFail();
        $this->actingAs($this->platform)->put(route('platform.companies.feature-overrides.update', $this->companyA), ['feature_id' => $inventory->id, 'enabled' => true])->assertRedirect();
        $this->post(route('logout'));
        $this->login($this->ownerA);
        $this->get(route('inventories.index'))->assertOk()->assertSee('Inventory JUMONO')->assertDontSee('Inventory BUDI');
        $this->post(route('logout'));
        $this->login($this->platform);
        $this->delete(route('platform.companies.feature-overrides.destroy', [$this->companyA, $inventory]))->assertRedirect();
        $this->post(route('logout'));
        $this->login($this->ownerA);
        $this->get(route('inventories.index'))->assertForbidden();
    }

    public function test_basic_override_off_hides_and_denies_then_remove_restores(): void
    {
        $rooms = Feature::where('key', 'rooms')->firstOrFail();
        $this->actingAs($this->platform)->put(route('platform.companies.feature-overrides.update', $this->companyA), ['feature_id' => $rooms->id, 'enabled' => false])->assertRedirect();
        $this->post(route('logout'));
        $this->login($this->ownerA);
        $this->get(route('rooms.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertForbidden();
        $this->post(route('logout'));
        $this->login($this->platform);
        $this->delete(route('platform.companies.feature-overrides.destroy', [$this->companyA, $rooms]));
        $this->post(route('logout'));
        $this->login($this->ownerA);
        $this->get(route('rooms.index'))->assertOk();
    }

    public function test_premium_customer_gets_premium_feature_with_company_isolation(): void
    {
        $this->login($this->ownerB);
        $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.current_company.id', $this->companyB->id)->where('features', fn ($features) => $features->contains('inventory') && $features->contains('financial_reports')));
        $this->get(route('inventories.index'))->assertOk()->assertSee('Inventory BUDI')->assertDontSee('Inventory JUMONO');
    }

    public function test_cross_company_direct_ids_are_denied_for_all_critical_domains(): void
    {
        $this->assignPlan($this->companyA, 'premium');
        $this->login($this->ownerA);
        foreach ([
            ['properties.show', $this->dataB['property']], ['rooms.show', $this->dataB['room']], ['tenants.show', $this->dataB['tenant']],
            ['rental-contracts.show', $this->dataB['contract']], ['bills.show', $this->dataB['bill']], ['payments.show', $this->dataB['payment']],
            ['maintenance-requests.show', $this->dataB['maintenance']], ['inventories.show', $this->dataB['inventory']],
        ] as [$route, $model]) {
            $this->get(route($route, $model->id))->assertNotFound();
        }
    }

    public function test_company_switch_changes_features_data_dashboard_and_reports_without_stale_state(): void
    {
        $this->login($this->switcher);
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.current_company.id', $this->companyA->id)->where('stats.total_properties', 1)->where('features', fn ($features) => ! $features->contains('inventory')));
        $this->put(route('companies.current.update'), ['company_id' => $this->companyB->id])->assertRedirect();
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.current_company.id', $this->companyB->id)->where('stats.total_properties', 1)->where('features', fn ($features) => $features->contains('inventory')));
        $this->get(route('inventories.index'))->assertSee('Inventory BUDI')->assertDontSee('Inventory JUMONO');
        $this->get(route('reports.occupancy'))->assertSee('Property BUDI')->assertDontSee('Property JUMONO');
    }

    public function test_operator_uses_own_account_permissions_and_only_assigned_company(): void
    {
        $this->login($this->operator);
        $this->assertFalse($this->operator->isPlatformSuperAdmin());
        $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.current_company.id', $this->companyA->id));
        $this->get(route('properties.index'))->assertSee('Property JUMONO')->assertDontSee('Property BUDI');
        $this->get(route('platform.companies.index'))->assertForbidden();
        $this->put(route('companies.current.update'), ['company_id' => $this->companyB->id])->assertForbidden();
    }

    public function test_revoked_operator_loses_stale_context_but_account_remains(): void
    {
        $this->login($this->operator);
        $this->get(route('dashboard'))->assertOk();
        CompanyUser::where('company_id', $this->companyA->id)->where('user_id', $this->operator->id)->update(['status' => 'revoked', 'revoked_at' => now()]);
        $this->get(route('properties.index'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $this->operator->id, 'is_active' => true]);
    }

    public function test_suspended_company_denies_owner_but_platform_still_manages_it(): void
    {
        $this->companyA->update(['status' => 'suspended']);
        $this->login($this->ownerA);
        $this->get(route('dashboard'))->assertForbidden();
        $this->post(route('logout'));
        $this->login($this->platform);
        $this->get(route('platform.companies.show', $this->companyA))->assertOk()->assertInertia(fn (Assert $page) => $page->where('features', fn ($features) => $features->every(fn ($feature) => $feature['effective'] === false)));
    }

    public function test_feature_permission_matrix_is_enforced_by_real_route(): void
    {
        $inventory = Feature::where('key', 'inventory')->firstOrFail();
        CompanyFeatureOverride::create(['company_id' => $this->companyA->id, 'feature_id' => $inventory->id, 'enabled' => true]);
        $this->login($this->operator);
        $this->get(route('inventories.index'))->assertOk(); // feature ON + permission ON

        $noPermission = $this->user('no.permission@kosmanager.test');
        $this->membership($this->companyA, $noPermission, 'customer', true, null);
        $this->post(route('logout'));
        $this->login($noPermission);
        $this->get(route('inventories.index'))->assertForbidden(); // feature ON + permission OFF

        CompanyFeatureOverride::where('company_id', $this->companyA->id)->where('feature_id', $inventory->id)->update(['enabled' => false]);
        $this->get(route('inventories.index'))->assertForbidden(); // feature OFF + permission OFF
        $this->post(route('logout'));
        $this->login($this->operator);
        $this->get(route('inventories.index'))->assertForbidden(); // feature OFF + permission ON
    }

    public function test_dashboard_reports_and_exports_are_company_isolated(): void
    {
        $this->assignPlan($this->companyA, 'premium');
        $this->login($this->ownerA);
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('stats.total_properties', 1)->where('stats.total_rooms', 1)->where('stats.active_tenants', 1));
        $this->get(route('reports.occupancy'))->assertSee('Property JUMONO')->assertDontSee('Property BUDI');
        $this->get(route('reports.tenants'))->assertSee('Tenant JUMONO')->assertDontSee('Tenant BUDI');
        $this->get(route('reports.maintenance'))->assertSee('Maintenance JUMONO')->assertDontSee('Maintenance BUDI');
        $this->get(route('reports.inventory'))->assertSee('Inventory JUMONO')->assertDontSee('Inventory BUDI');
        $this->get(route('reports.export.excel'))->assertOk();
        $this->get(route('reports.export.pdf'))->assertOk();
    }

    public function test_login_refresh_navigation_switch_logout_and_login_again_lifecycle(): void
    {
        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.user', null)->where('auth.current_company', null));
        $this->login($this->switcher)->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('tenants.index'))->assertOk();
        $this->put(route('companies.current.update'), ['company_id' => $this->companyB->id])->assertRedirect();
        $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.current_company.id', $this->companyB->id)->where('features', fn ($features) => $features->isNotEmpty()));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertOk();
        $this->login($this->switcher);
        $this->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.current_company.id', $this->companyA->id));
    }

    public function test_stale_intended_feature_url_never_breaks_login(): void
    {
        $this->get(route('inventories.index'))->assertRedirect(route('login'));
        $this->assertSame(route('inventories.index'), session('url.intended'));

        $this->login($this->ownerA)->assertRedirect(route('dashboard'));
        $this->assertNull(session('url.intended'));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_platform_and_customer_navigation_are_separate(): void
    {
        $this->login($this->platform);
        $this->get(route('platform.companies.index'))->assertInertia(fn (Assert $page) => $page->where('auth.user.is_platform_super_admin', true)->where('auth.current_company', null)->where('features', fn ($features) => $features->isEmpty()));
        $this->post(route('logout'));
        $this->login($this->ownerA);
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.user.is_platform_super_admin', false)->where('auth.current_company.id', $this->companyA->id)->where('features', fn ($features) => $features->isNotEmpty()));
        $this->get(route('platform.companies.index'))->assertForbidden();
    }

    private function user(string $email): User
    {
        return User::factory()->create(['email' => $email, 'password' => 'password', 'is_active' => true]);
    }

    private function membership(Company $company, User $user, string $type, bool $default, ?string $role): void
    {
        CompanyUser::updateOrCreate(['company_id' => $company->id, 'user_id' => $user->id], ['membership_type' => $type, 'status' => 'active', 'is_default' => $default, 'joined_at' => now()]);
        if ($role) {
            setPermissionsTeamId($company->id);
            $user->unsetRelation('roles')->syncRoles([$role]);
            setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        }
    }

    private function assignPlan(Company $company, string $key): void
    {
        CompanyPlanAssignment::updateOrCreate(['company_id' => $company->id], ['plan_id' => Plan::where('key', $key)->value('id'), 'status' => 'active', 'starts_at' => now(), 'ends_at' => null]);
    }

    private function dataset(Company $company, string $suffix): array
    {
        $property = Property::factory()->create(['company_id' => $company->id, 'name' => "Property {$suffix}"]);
        $room = Room::factory()->create(['property_id' => $property->id, 'name' => "Room {$suffix}"]);
        $tenant = Tenant::factory()->create(['company_id' => $company->id, 'name' => "Tenant {$suffix}", 'status' => 'active']);
        $contract = RentalContract::factory()->create(['tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_id' => $room->id, 'contract_number' => "CTR-{$suffix}"]);
        $method = PaymentMethod::factory()->create(['company_id' => $company->id, 'name' => "Method {$suffix}"]);
        $bill = Bill::factory()->create(['tenant_id' => $tenant->id, 'rental_contract_id' => $contract->id, 'property_id' => $property->id, 'room_id' => $room->id, 'bill_number' => "BILL-{$suffix}"]);
        $payment = Payment::factory()->create(['bill_id' => $bill->id, 'tenant_id' => $tenant->id, 'payment_method_id' => $method->id, 'payment_number' => "PAY-{$suffix}"]);
        $maintenance = MaintenanceRequest::factory()->create(['property_id' => $property->id, 'room_id' => $room->id, 'tenant_id' => $tenant->id, 'title' => "Maintenance {$suffix}"]);
        $inventory = Inventory::factory()->create(['property_id' => $property->id, 'room_id' => $room->id, 'name' => "Inventory {$suffix}"]);
        return compact('property', 'room', 'tenant', 'contract', 'bill', 'payment', 'maintenance', 'inventory');
    }

    private function login(User $user)
    {
        return $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
    }
}
