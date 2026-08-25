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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class SidebarMenuFeatureIntegrationTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    private User $platformAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->platformAdmin = $this->actingAsCompanySuperAdmin();
    }

    public function test_basic_and_premium_companies_share_their_own_navigation_features(): void
    {
        $this->assign($this->testCompany, 'basic');
        $this->assertSharedFeaturesContain(['dashboard', 'properties', 'rooms', 'tenants', 'rental_contracts']);
        $this->assertSharedFeaturesExclude(['billing', 'inventory', 'financial_reports']);

        $this->assign($this->testCompany, 'premium');
        $this->assertSharedFeaturesContain(['billing', 'inventory', 'financial_reports']);
    }

    public function test_company_override_controls_the_shared_menu_feature(): void
    {
        $this->assign($this->testCompany, 'basic');
        $this->override($this->testCompany, 'inventory', true);
        $this->assertSharedFeaturesContain(['inventory']);

        $this->override($this->testCompany, 'inventory', false);
        $this->assertSharedFeaturesExclude(['inventory']);
    }

    public function test_company_switching_refreshes_navigation_features_in_both_directions(): void
    {
        $companyB = Company::factory()->create();
        CompanyUser::create([
            'company_id' => $companyB->id,
            'user_id' => $this->platformAdmin->id,
            'membership_type' => 'operator',
            'status' => 'active',
        ]);
        $this->assign($companyB, 'basic');

        $this->assertSharedFeaturesContain(['inventory']);
        $this->put(route('companies.current.update'), ['company_id' => $companyB->id])->assertRedirect();
        $this->assertSharedFeaturesExclude(['inventory']);
        $this->put(route('companies.current.update'), ['company_id' => $this->testCompany->id])->assertRedirect();
        $this->assertSharedFeaturesContain(['inventory']);
    }

    public function test_suspended_and_inactive_companies_share_no_company_features(): void
    {
        foreach (['suspended', 'inactive'] as $status) {
            $this->testCompany->update(['status' => $status]);
            app(CompanyContext::class)->forgetResolved();

            $this->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page
                ->where('features', fn ($features) => $features->isEmpty()));
        }
    }

    public function test_nested_group_input_supports_hidden_and_partially_visible_parents(): void
    {
        $this->assign($this->testCompany, 'basic');
        $this->assertSharedFeaturesExclude(['billing', 'payments', 'deposits', 'expenses', 'meter_readings', 'arrears']);

        $this->override($this->testCompany, 'billing', true);
        $this->assertSharedFeaturesContain(['billing']);
        $this->assertSharedFeaturesExclude(['payments', 'deposits', 'expenses', 'meter_readings', 'arrears']);
    }

    public function test_permissions_are_shared_separately_and_direct_url_remains_protected(): void
    {
        $this->override($this->testCompany, 'inventory', false);

        $this->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page
            ->has('auth.user.all_permissions')
            ->where('features', fn ($features) => ! $features->contains('inventory')));

        $this->get(route('inventories.index'))->assertForbidden();
        $this->get(route('profile.edit'))->assertOk();
    }

    private function assertSharedFeaturesContain(array $keys): void
    {
        $this->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page
            ->where('features', fn ($features) => collect($keys)->every(fn ($key) => $features->contains($key))));
    }

    private function assertSharedFeaturesExclude(array $keys): void
    {
        $this->get(route('profile.edit'))->assertInertia(fn (Assert $page) => $page
            ->where('features', fn ($features) => collect($keys)->every(fn ($key) => ! $features->contains($key))));
    }

    private function override(Company $company, string $featureKey, bool $enabled): void
    {
        CompanyFeatureOverride::updateOrCreate([
            'company_id' => $company->id,
            'feature_id' => Feature::query()->where('key', $featureKey)->value('id'),
        ], ['enabled' => $enabled]);
    }

    private function assign(Company $company, string $planKey): void
    {
        CompanyPlanAssignment::updateOrCreate(['company_id' => $company->id], [
            'plan_id' => Plan::query()->where('key', $planKey)->value('id'),
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => null,
        ]);
    }
}
