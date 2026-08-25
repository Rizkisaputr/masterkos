<?php

namespace Tests\Feature;

use App\Enums\CompanyMembershipStatus;
use App\Models\Company;
use App\Models\CompanyPlanAssignment;
use App\Models\CompanyUser;
use App\Models\Plan;
use App\Models\Property;
use App\Models\User;
use App\Services\CompanyContext;
use App\Support\CompanyPermissionTeamResolver;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CompanyContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(SaasFeaturePlanSeeder::class);

        Route::middleware(['web', 'auth', 'company.context'])
            ->get('/testing/current-company', fn (CompanyContext $context) => response()->json([
                'company_id' => $context->current()?->id,
                'permission_team_id' => getPermissionsTeamId(),
            ]));
    }

    protected function tearDown(): void
    {
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        parent::tearDown();
    }

    public function test_user_without_membership_cannot_select_company(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->create();

        $this->actingAs($user)
            ->put(route('companies.current.update'), ['company_id' => $company->id])
            ->assertForbidden();
    }

    public function test_user_with_active_membership_can_select_company(): void
    {
        [$user, $company] = $this->memberWithCompany();

        $this->actingAs($user)
            ->put(route('companies.current.update'), ['company_id' => $company->id])
            ->assertRedirect();

        $this->assertSame($company->id, session(CompanyContext::SESSION_KEY));
    }

    public function test_revoked_membership_cannot_select_company(): void
    {
        [$user, $company] = $this->memberWithCompany(CompanyMembershipStatus::Revoked->value);

        $this->actingAs($user)
            ->put(route('companies.current.update'), ['company_id' => $company->id])
            ->assertForbidden();
    }

    public function test_user_cannot_select_another_users_company(): void
    {
        [$user] = $this->memberWithCompany();
        [, $otherCompany] = $this->memberWithCompany();

        $this->actingAs($user)
            ->put(route('companies.current.update'), ['company_id' => $otherCompany->id])
            ->assertForbidden();
    }

    public function test_current_company_and_permission_team_are_resolved_from_session(): void
    {
        [$user, $company] = $this->memberWithCompany();

        $this->actingAs($user)
            ->withSession([CompanyContext::SESSION_KEY => $company->id])
            ->get('/testing/current-company')
            ->assertOk()
            ->assertJson([
                'company_id' => $company->id,
                'permission_team_id' => $company->id,
            ]);
    }

    public function test_switching_company_updates_resolved_context(): void
    {
        [$user, $firstCompany] = $this->memberWithCompany();
        $secondCompany = Company::factory()->create();
        $this->attachMembership($user, $secondCompany);

        $this->actingAs($user)
            ->withSession([CompanyContext::SESSION_KEY => $firstCompany->id])
            ->put(route('companies.current.update'), ['company_id' => $secondCompany->id])
            ->assertRedirect();

        $this->get('/testing/current-company')
            ->assertJsonPath('company_id', $secondCompany->id)
            ->assertJsonPath('permission_team_id', $secondCompany->id);
    }

    public function test_spatie_roles_are_scoped_by_current_company(): void
    {
        [$user, $firstCompany] = $this->memberWithCompany();
        $secondCompany = Company::factory()->create();
        $this->attachMembership($user, $secondCompany);

        setPermissionsTeamId($firstCompany->id);
        $user->assignRole('owner');

        setPermissionsTeamId($secondCompany->id);
        $user->assignRole('staff');

        $this->assertTrue($user->fresh()->hasRole('staff'));
        $this->assertFalse($user->fresh()->hasRole('owner'));

        setPermissionsTeamId($firstCompany->id);
        $this->assertTrue($user->fresh()->hasRole('owner'));
        $this->assertFalse($user->fresh()->hasRole('staff'));
    }

    public function test_platform_superadmin_can_still_login_and_use_existing_permissions(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $user->assignRole('superadmin');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('platform.companies.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isPlatformSuperAdmin());
        $this->assertTrue($user->can('view properties'));
    }

    public function test_property_create_uses_current_company_and_ignores_arbitrary_company_id(): void
    {
        [$user, $company] = $this->superadminWithCompany();
        $otherCompany = Company::factory()->create();

        $data = Property::factory()->make()->toArray();
        $data['company_id'] = $otherCompany->id;

        $this->actingAs($user)
            ->withSession([CompanyContext::SESSION_KEY => $company->id])
            ->post(route('properties.store'), $data)
            ->assertRedirect(route('properties.index'));

        $this->assertDatabaseHas('properties', [
            'code' => $data['code'],
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseMissing('properties', [
            'code' => $data['code'],
            'company_id' => $otherCompany->id,
        ]);
    }

    public function test_property_update_cannot_access_or_move_another_company_property(): void
    {
        [$user, $company] = $this->superadminWithCompany();
        $otherCompany = Company::factory()->create();
        $property = Property::factory()->for($otherCompany)->create();

        $data = Property::factory()->make()->toArray();
        $data['company_id'] = $company->id;

        $this->actingAs($user)
            ->withSession([CompanyContext::SESSION_KEY => $company->id])
            ->put(route('properties.update', $property->id), $data)
            ->assertNotFound();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'company_id' => $otherCompany->id,
        ]);

        $ownedProperty = Property::factory()->for($company)->create();
        $ownedData = Property::factory()->make()->toArray();
        $ownedData['company_id'] = $otherCompany->id;

        $this->put(route('properties.update', $ownedProperty->id), $ownedData)
            ->assertRedirect(route('properties.index'));

        $this->assertDatabaseHas('properties', [
            'id' => $ownedProperty->id,
            'company_id' => $company->id,
        ]);
    }

    private function memberWithCompany(string $status = CompanyMembershipStatus::Active->value): array
    {
        $user = User::factory()->create();
        $company = Company::factory()->create();
        CompanyPlanAssignment::create([
            'company_id' => $company->id,
            'plan_id' => Plan::query()->where('key', 'basic')->value('id'),
            'status' => 'active',
            'starts_at' => now(),
        ]);
        $this->attachMembership($user, $company, $status);

        return [$user, $company];
    }

    private function superadminWithCompany(): array
    {
        [$user, $company] = $this->memberWithCompany();
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $user->assignRole('superadmin');

        return [$user, $company];
    }

    private function attachMembership(User $user, Company $company, string $status = CompanyMembershipStatus::Active->value): void
    {
        CompanyUser::create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_type' => 'customer',
            'status' => $status,
            'is_default' => true,
        ]);
    }
}
