<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\Feature;
use App\Models\Plan;
use App\Services\EffectiveFeatureService;
use App\Services\FeatureDependencyService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class SaasFeaturePlanFoundationTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
        $this->seed(\Database\Seeders\SaasFeaturePlanSeeder::class);
        $this->assign($this->testCompany, 'basic');
    }

    public function test_feature_can_be_created_and_key_is_unique(): void
    {
        Feature::create(['key' => 'custom_existing_module', 'name' => 'Custom', 'module' => 'custom', 'status' => 'active']);
        $this->assertDatabaseHas('features', ['key' => 'custom_existing_module']);

        $this->expectException(QueryException::class);
        Feature::create(['key' => 'custom_existing_module', 'name' => 'Duplicate', 'module' => 'custom', 'status' => 'active']);
    }

    public function test_dependency_can_be_added_and_circular_dependency_is_rejected(): void
    {
        $a = Feature::create(['key' => 'dependency_a', 'name' => 'A', 'module' => 'test', 'status' => 'active']);
        $b = Feature::create(['key' => 'dependency_b', 'name' => 'B', 'module' => 'test', 'status' => 'active']);
        $service = app(FeatureDependencyService::class);
        $service->addDependency($a, $b);
        $this->assertTrue($a->dependencies()->whereKey($b->id)->exists());

        $this->expectException(ValidationException::class);
        $service->addDependency($b, $a);
    }

    public function test_resolver_fails_loudly_for_circular_configuration(): void
    {
        $a = Feature::create(['key' => 'corrupt_a', 'name' => 'A', 'module' => 'test', 'status' => 'active']);
        $b = Feature::create(['key' => 'corrupt_b', 'name' => 'B', 'module' => 'test', 'status' => 'active']);
        DB::table('feature_dependencies')->insert([
            ['feature_id' => $a->id, 'depends_on_feature_id' => $b->id, 'created_at' => now(), 'updated_at' => now()],
            ['feature_id' => $b->id, 'depends_on_feature_id' => $a->id, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->expectException(\LogicException::class);
        app(EffectiveFeatureService::class)->getEnabledFeatures();
    }

    public function test_seeded_basic_and_premium_plans_have_expected_audited_features(): void
    {
        $basic = Plan::where('key', 'basic')->firstOrFail();
        $premium = Plan::where('key', 'premium')->firstOrFail();

        $this->assertTrue($basic->features()->where('key', 'dashboard')->exists());
        $this->assertTrue($basic->features()->where('key', 'rental_contracts')->exists());
        $this->assertFalse($basic->features()->where('key', 'billing')->exists());
        $this->assertTrue($premium->features()->where('key', 'billing')->exists());
        $this->assertTrue($premium->features()->where('key', 'inventory')->exists());
        $this->assertTrue($premium->features()->where('key', 'financial_reports')->exists());
        $this->assertGreaterThan($basic->features()->count(), $premium->features()->count());
    }

    public function test_company_has_only_one_plan_assignment(): void
    {
        $this->assertDatabaseHas('company_plan_assignments', ['company_id' => $this->testCompany->id, 'status' => 'active']);
        $this->expectException(QueryException::class);
        CompanyPlanAssignment::create([
            'company_id' => $this->testCompany->id,
            'plan_id' => Plan::where('key', 'premium')->value('id'),
            'status' => 'active',
        ]);
    }

    public function test_plan_defaults_and_company_overrides_resolve_with_expected_priority(): void
    {
        $service = app(EffectiveFeatureService::class);
        $this->assertTrue($service->hasFeature('dashboard'));
        $this->assertFalse($service->hasFeature('inventory'));

        $this->override('inventory', true);
        $this->assertTrue($service->hasFeature('inventory'));

        $this->override('dashboard', false);
        $this->assertFalse($service->hasFeature('dashboard'));
        $this->assertTrue($service->hasFeature('rooms'));
    }

    public function test_dependency_blocks_enabled_override_when_required_features_are_off(): void
    {
        $this->override('expenses', true);
        $this->assertFalse(app(EffectiveFeatureService::class)->hasFeature('expenses'));

        $this->override('inventory', true);
        $this->override('rooms', false);
        $this->assertFalse(app(EffectiveFeatureService::class)->hasFeature('inventory'));
    }

    public function test_suspended_and_inactive_companies_have_no_effective_features(): void
    {
        $service = app(EffectiveFeatureService::class);
        $this->testCompany->update(['status' => CompanyStatus::Suspended]);
        $this->assertSame([], $service->getEnabledFeatures()->all());

        $this->testCompany->update(['status' => CompanyStatus::Inactive]);
        $this->assertSame([], $service->getEnabledFeatures()->all());
    }

    public function test_service_only_reads_entitlements_from_current_company_context(): void
    {
        $companyB = Company::factory()->create();
        $this->assign($companyB, 'premium');
        CompanyFeatureOverride::create([
            'company_id' => $companyB->id,
            'feature_id' => Feature::where('key', 'dashboard')->value('id'),
            'enabled' => false,
        ]);

        $service = app(EffectiveFeatureService::class);
        $this->assertTrue($service->hasFeature('dashboard'));
        $this->assertFalse($service->hasFeature('billing'));
        $this->assertTrue(Plan::where('key', 'premium')->firstOrFail()->features()->where('key', 'billing')->exists());
    }

    private function assign(Company $company, string $planKey): CompanyPlanAssignment
    {
        return CompanyPlanAssignment::updateOrCreate(['company_id' => $company->id], [
            'plan_id' => Plan::where('key', $planKey)->value('id'),
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => null,
        ]);
    }

    private function override(string $featureKey, bool $enabled): CompanyFeatureOverride
    {
        return CompanyFeatureOverride::updateOrCreate([
            'company_id' => $this->testCompany->id,
            'feature_id' => Feature::where('key', $featureKey)->value('id'),
        ], ['enabled' => $enabled, 'reason' => 'Test override']);
    }
}
