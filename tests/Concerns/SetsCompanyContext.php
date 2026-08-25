<?php
namespace Tests\Concerns;

use App\Models\{Company,CompanyPlanAssignment,CompanyUser,Plan,User};
use App\Services\CompanyContext;
use App\Support\CompanyPermissionTeamResolver;

trait SetsCompanyContext
{
    protected Company $testCompany;

    protected function actingAsCompanySuperAdmin(): User
    {
        $this->testCompany = Company::factory()->create();
        $user = User::factory()->create();
        CompanyUser::create(['company_id'=>$this->testCompany->id,'user_id'=>$user->id,'membership_type'=>'customer','status'=>'active','is_default'=>true]);
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        $user->assignRole('superadmin');
        $this->actingAs($user)->withSession([CompanyContext::SESSION_KEY => $this->testCompany->id]);
        app(CompanyContext::class)->set($user, $this->testCompany);
        if (! Plan::where('key', 'premium')->exists()) {
            $this->seed(\Database\Seeders\SaasFeaturePlanSeeder::class);
        }
        CompanyPlanAssignment::updateOrCreate(['company_id' => $this->testCompany->id], [
            'plan_id' => Plan::where('key', 'premium')->value('id'), 'status' => 'active', 'starts_at' => now(), 'ends_at' => null,
        ]);
        return $user;
    }
}
