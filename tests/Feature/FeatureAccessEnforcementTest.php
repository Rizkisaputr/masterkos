<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\User;
use App\Services\CompanyContext;
use App\Support\CompanyPermissionTeamResolver;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class FeatureAccessEnforcementTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->superadmin = $this->actingAsCompanySuperAdmin();
    }

    public function test_enabled_features_allow_representative_routes_across_modules(): void
    {
        $routes = [
            route('dashboard'), route('properties.index'), route('tenants.index'), route('rental-contracts.index'),
            route('bills.index'), route('payments.index'), route('maintenance-requests.index'), route('inventories.index'),
            route('announcements.index'), route('reports.occupancy'),
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }

        $this->get(route('reports.export.excel', ['type' => 'occupancy']))->assertOk();
    }

    public function test_premium_owner_and_operator_can_open_contract_extensions_and_room_transfers(): void
    {
        foreach (['owner', 'admin'] as $role) {
            $user = User::factory()->create();
            CompanyUser::create([
                'company_id' => $this->testCompany->id,
                'user_id' => $user->id,
                'membership_type' => $role === 'owner' ? 'customer' : 'operator',
                'status' => 'active',
                'is_default' => true,
            ]);
            setPermissionsTeamId($this->testCompany->id);
            $user->assignRole($role);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);

            $this->actingAs($user)->withSession([CompanyContext::SESSION_KEY => $this->testCompany->id]);
            app(CompanyContext::class)->forgetResolved();

            $this->get(route('contract-extensions.index'))->assertOk();
            $this->get(route('room-transfers.index'))->assertOk();
        }
    }

    public function test_feature_disabled_denies_even_when_permission_is_granted(): void
    {
        $this->override($this->testCompany, 'inventory', false);

        $this->get(route('inventories.index'))->assertForbidden();
    }

    public function test_feature_enabled_still_requires_permission(): void
    {
        $staff = User::factory()->create();
        CompanyUser::create(['company_id' => $this->testCompany->id, 'user_id' => $staff->id, 'membership_type' => 'customer', 'status' => 'active']);
        $this->actingAs($staff)->withSession([CompanyContext::SESSION_KEY => $this->testCompany->id]);
        app(CompanyContext::class)->forgetResolved();

        $this->get(route('inventories.index'))->assertForbidden();
    }

    public function test_switching_company_immediately_changes_feature_access(): void
    {
        $companyB = Company::factory()->create();
        CompanyUser::create(['company_id' => $companyB->id, 'user_id' => $this->superadmin->id, 'membership_type' => 'operator', 'status' => 'active']);
        $this->assign($companyB, 'basic');

        $this->get(route('inventories.index'))->assertOk();
        $this->put(route('companies.current.update'), ['company_id' => $companyB->id])->assertRedirect();
        $this->get(route('inventories.index'))->assertForbidden();
        $this->get(route('rooms.index'))->assertOk();
    }

    public function test_suspended_and_inactive_company_routes_are_denied(): void
    {
        $this->testCompany->update(['status' => 'suspended']);
        $this->get(route('dashboard'))->assertForbidden();

        $this->testCompany->update(['status' => 'inactive']);
        app(CompanyContext::class)->forgetResolved();
        $this->withSession([CompanyContext::SESSION_KEY => $this->testCompany->id])->get(route('dashboard'))->assertForbidden();
    }

    public function test_unauthorized_company_context_is_rejected(): void
    {
        $foreign = Company::factory()->create();

        $this->put(route('companies.current.update'), ['company_id' => $foreign->id])->assertForbidden();
    }

    public function test_dependency_pruned_feature_is_denied_by_real_route(): void
    {
        $this->override($this->testCompany, 'rooms', false);
        $this->override($this->testCompany, 'inventory', true);

        $this->get(route('inventories.index'))->assertForbidden();
    }

    public function test_platform_route_remains_available_without_company_feature_gate(): void
    {
        $this->override($this->testCompany, 'dashboard', false);

        $this->get(route('profile.edit'))->assertOk();
        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_inertia_shares_only_effective_feature_keys(): void
    {
        $this->override($this->testCompany, 'inventory', false);

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('features')
            ->where('features', fn ($features) => $features->contains('dashboard') && ! $features->contains('inventory')));
    }

    public function test_export_requires_both_export_and_requested_report_feature(): void
    {
        $this->override($this->testCompany, 'financial_reports', false);

        $this->get(route('reports.export.excel', ['type' => 'financial']))->assertForbidden();
        $this->get(route('reports.export.excel', ['type' => 'occupancy']))->assertOk();
    }

    private function override(Company $company, string $featureKey, bool $enabled): void
    {
        CompanyFeatureOverride::updateOrCreate([
            'company_id' => $company->id,
            'feature_id' => Feature::where('key', $featureKey)->value('id'),
        ], ['enabled' => $enabled]);
    }

    private function assign(Company $company, string $planKey): void
    {
        CompanyPlanAssignment::updateOrCreate(['company_id' => $company->id], [
            'plan_id' => Plan::where('key', $planKey)->value('id'), 'status' => 'active', 'starts_at' => now(), 'ends_at' => null,
        ]);
    }
}
