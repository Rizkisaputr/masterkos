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
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanyContextAuthRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SaasFeaturePlanSeeder::class);

        $this->admin = User::factory()->create([
            'email' => 'admin@kosmanager.test',
            'password' => 'password',
            'is_active' => true,
        ]);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $this->admin->assignRole('superadmin');

        $this->company = Company::factory()->create(['name' => 'Jumono']);
        CompanyUser::create([
            'company_id' => $this->company->id,
            'user_id' => $this->admin->id,
            'membership_type' => 'customer',
            'status' => 'active',
            'is_default' => true,
        ]);
        $this->assignPlan($this->company, 'basic');
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_guest_login_and_dashboard_authentication_boundaries_are_preserved(): void
    {
        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->where('auth.current_company', null)
            ->where('features', fn ($features) => $features->isEmpty()));

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_real_login_resolves_default_company_and_keeps_features_across_requests(): void
    {
        // Inertia reads team-scoped roles on the first authenticated response.
        // A runtime database that missed this migration fails after login.
        $this->assertTrue(Schema::hasColumn('roles', 'company_id'));
        $this->assertTrue(Schema::hasColumn('model_has_roles', 'company_id'));
        $this->assertTrue(Schema::hasColumn('model_has_permissions', 'company_id'));

        $this->post(route('login'), [
            'email' => 'admin@kosmanager.test',
            'password' => 'password',
        ])->assertRedirect(route('platform.companies.index'));

        $this->assertAuthenticatedAs($this->admin);
        $this->assertSame($this->company->id, session(CompanyContext::SESSION_KEY));

        foreach ([route('dashboard'), route('rooms.index'), route('dashboard')] as $url) {
            $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('auth.current_company.id', $this->company->id)
                ->where('features', fn ($features) => $features->contains('dashboard')
                    && $features->contains('rooms')
                    && $features->contains('tenants')));

            $this->assertSame($this->company->id, session(CompanyContext::SESSION_KEY));
        }
    }

    public function test_company_switch_persists_through_refresh_and_navigation(): void
    {
        $companyB = Company::factory()->create(['name' => 'Company B']);
        CompanyUser::create([
            'company_id' => $companyB->id,
            'user_id' => $this->admin->id,
            'membership_type' => 'operator',
            'status' => 'active',
            'is_default' => false,
        ]);
        $this->assignPlan($companyB, 'premium');
        $this->loginAdmin();

        $this->put(route('companies.current.update'), ['company_id' => $companyB->id])->assertRedirect();
        $this->assertSame($companyB->id, session(CompanyContext::SESSION_KEY));

        foreach ([route('dashboard'), route('inventories.index'), route('dashboard')] as $url) {
            $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('auth.current_company.id', $companyB->id)
                ->where('features', fn ($features) => $features->contains('inventory')));
        }
    }

    public function test_logout_clears_authentication_and_company_context_then_login_is_available(): void
    {
        $this->loginAdmin();
        $this->get(route('dashboard'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull(session(CompanyContext::SESSION_KEY));

        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->where('auth.current_company', null)
            ->where('features', fn ($features) => $features->isEmpty()));
    }

    public function test_authenticated_user_without_active_company_is_logged_out_and_can_recover_at_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Akun tidak memiliki perusahaan aktif. Silakan masuk dengan akun yang memiliki akses perusahaan.');

        $this->assertGuest();
        $this->assertNull(session(CompanyContext::SESSION_KEY));

        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->where('auth.current_company', null)
            ->where('features', fn ($features) => $features->isEmpty())
            ->where('error', 'Akun tidak memiliki perusahaan aktif. Silakan masuk dengan akun yang memiliki akses perusahaan.'));
    }

    public function test_feature_access_and_platform_activity_log_boundaries_remain_independent(): void
    {
        $this->loginAdmin();
        CompanyFeatureOverride::create([
            'company_id' => $this->company->id,
            'feature_id' => Feature::query()->where('key', 'inventory')->value('id'),
            'enabled' => true,
        ]);

        $this->get(route('inventories.index'))->assertOk();
        CompanyFeatureOverride::query()->where('company_id', $this->company->id)->update(['enabled' => false]);
        $this->get(route('inventories.index'))->assertForbidden();

        $this->get(route('activity-logs.index'))->assertOk();
        $this->post(route('logout'));
        $this->get(route('activity-logs.index'))->assertRedirect(route('login'));
    }

    private function loginAdmin(): void
    {
        $this->post(route('login'), [
            'email' => 'admin@kosmanager.test',
            'password' => 'password',
        ])->assertRedirect(route('platform.companies.index'));
    }

    private function assignPlan(Company $company, string $plan): void
    {
        CompanyPlanAssignment::updateOrCreate(['company_id' => $company->id], [
            'plan_id' => Plan::query()->where('key', $plan)->value('id'),
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => null,
        ]);
    }
}
