<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Support\CompanyPermissionTeamResolver;
use App\Support\TenantPortalPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TenantPortalRoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(TenantPortalPermissions::ALL)->map(
            fn (string $name) => Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])
        );

        // Remediate the legacy global template so it can no longer grant admin CRUD.
        $legacyTemplate = Role::query()->firstOrCreate([
            'company_id' => null,
            'name' => TenantPortalPermissions::ROLE,
            'guard_name' => 'web',
        ]);
        $legacyTemplate->syncPermissions($permissions);

        Company::query()->select('id')->each(function (Company $company) use ($permissions): void {
            $role = Role::query()->firstOrCreate([
                'company_id' => $company->id,
                'name' => TenantPortalPermissions::ROLE,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($permissions);
        });

        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
