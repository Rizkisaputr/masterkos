<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use App\Support\TenantPortalPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class TenantPortalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->where('code', 'JUMONO')->first();
        $tenant = Tenant::query()->where('company_id', $company?->id)
            ->where('tenant_number', 'TNT-DEMO-001')->first();

        if (! $company || ! $tenant) {
            return;
        }

        $user = User::withTrashed()->firstOrNew(['email' => 'tenant.demo@kosmanager.test']);
        $user->fill(['name' => $tenant->name, 'is_active' => true]);
        if (! $user->exists) {
            $user->password = Hash::make('password');
            $user->email_verified_at = now();
        }
        $user->deleted_at = null;
        $user->save();

        if (Tenant::query()->where('user_id', $user->id)->whereKeyNot($tenant->id)->exists()) {
            return;
        }

        $tenant->forceFill([
            'user_id' => $user->id,
            'portal_access_status' => 'active',
            'portal_activated_at' => $tenant->portal_activated_at ?? now(),
            'portal_deactivated_at' => null,
        ])->save();

        $contract = $tenant->rentalContracts()->active()->latest('start_date')->first();
        if ($contract && ! $contract->next_due_date) {
            $nextDue = now($company->timezone)->startOfMonth()->day(min($contract->due_day, now()->daysInMonth));
            if ($nextDue->isPast()) {
                $nextDue->addMonthNoOverflow()->day(min($contract->due_day, $nextDue->daysInMonth));
            }
            $contract->update([
                'billing_anchor_date' => $contract->start_date,
                'billing_interval_months' => 1,
                'next_due_date' => $nextDue->toDateString(),
            ]);
        }

        setPermissionsTeamId($company->id);
        $role = Role::query()->where('company_id', $company->id)->where('name', TenantPortalPermissions::ROLE)->first();
        if ($role) {
            $user->assignRole($role);
        }
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
    }
}
