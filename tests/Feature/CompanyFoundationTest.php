<?php

namespace Tests\Feature;

use App\Enums\CompanyMembershipStatus;
use App\Enums\CompanyMembershipType;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_be_created(): void
    {
        $company = Company::factory()->create();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'status' => CompanyStatus::Active->value,
        ]);
    }

    public function test_user_can_have_company_membership(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->create();

        $company->users()->attach($user, [
            'membership_type' => CompanyMembershipType::Customer->value,
            'status' => CompanyMembershipStatus::Active->value,
            'is_default' => true,
            'joined_at' => now(),
        ]);

        $this->assertTrue($user->fresh()->companies->contains($company));
        $this->assertTrue($company->fresh()->users->contains($user));
    }

    public function test_user_can_belong_to_multiple_companies(): void
    {
        $user = User::factory()->create();
        $companies = Company::factory()->count(2)->create();

        foreach ($companies as $company) {
            CompanyUser::create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'membership_type' => CompanyMembershipType::Operator,
                'status' => CompanyMembershipStatus::Active,
            ]);
        }

        $this->assertCount(2, $user->fresh()->companies);
    }

    public function test_duplicate_company_membership_is_rejected(): void
    {
        $user = User::factory()->create();
        $company = Company::factory()->create();
        $membership = [
            'company_id' => $company->id,
            'user_id' => $user->id,
            'membership_type' => CompanyMembershipType::Customer,
            'status' => CompanyMembershipStatus::Active,
        ];

        CompanyUser::create($membership);

        $this->expectException(QueryException::class);
        CompanyUser::create($membership);
    }

    public function test_property_belongs_to_company(): void
    {
        $company = Company::factory()->create();
        $property = Property::factory()->for($company)->create();

        $this->assertTrue($property->company->is($company));
        $this->assertTrue($company->properties->contains($property));
    }

    public function test_existing_authentication_and_permission_still_work(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['password' => 'secret-password']);
        $user->assignRole('superadmin');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('platform.companies.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasRole('superadmin'));
        $this->assertNotEmpty($user->fresh()->getAllPermissions());
    }
}
