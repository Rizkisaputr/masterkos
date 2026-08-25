<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\ContractStatus;
use App\Enums\PortalAccessStatus;
use App\Models\ActivityLog;
use App\Models\RentalContract;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantPortalPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TenantPortalAccountService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly EffectiveFeatureService $features,
        private readonly TenantInternalLoginService $internalLogins,
    ) {}

    public function readiness(Tenant $tenant): array
    {
        $company = $this->companyContext->current() ?? abort(403);
        $this->assertTenantCompany($tenant, $company->id);
        $contract = RentalContract::query()->where('tenant_id', $tenant->id)
            ->whereHas('property', fn ($query) => $query->where('company_id', $company->id))
            ->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring])
            ->with(['property:id,name,company_id', 'room:id,property_id,code,name'])->latest('start_date')->first();
        $checks = [
            'tenant_data' => filled($tenant->name) && filled($tenant->phone),
            'room' => (bool) ($contract?->room && $contract->property && $contract->room->property_id === $contract->property_id),
            'active_contract' => (bool) $contract,
            'billing_schedule' => (bool) ($contract && $contract->rental_price > 0 && $contract->rental_cycle
                && $contract->billing_anchor_date && $contract->billing_interval_months >= 1 && $contract->next_due_date),
            'login_configuration' => filled($company->code) && filled(config('tenant_portal.login_domain')),
            'portal_account' => (bool) $tenant->user_id,
        ];
        $minimumReady = collect($checks)->except('portal_account')->every(fn ($ready) => $ready === true);

        return [
            'checks' => $checks, 'minimum_ready' => $minimumReady,
            'status' => $tenant->portal_access_status?->value ?? PortalAccessStatus::Pending->value,
            'label' => $tenant->portal_access_status === PortalAccessStatus::Active ? 'Portal Aktif' : ($minimumReady ? 'Siap Aktifkan Portal' : 'Belum Lengkap'),
            'contract' => $contract,
            'feature_enabled' => $company->status === CompanyStatus::Active && $this->features->getEnabledFeaturesFor($company)->contains('tenant_portal'),
        ];
    }

    /** @return array{tenant: Tenant, login: string, initial_password: string} */
    public function activateAutomatically(Tenant $tenant): array
    {
        $company = $this->companyContext->current() ?? abort(403);
        $this->assertActivationReady($tenant);
        if ($tenant->user_id) {
            throw ValidationException::withMessages(['portal' => 'Penghuni sudah memiliki akun portal.']);
        }

        [$login, $initialPassword, $linked] = DB::transaction(function () use ($company, $tenant): array {
            $login = $this->internalLogins->generate($company, $tenant->name);
            $initialPassword = $this->generateTemporaryPassword($company->code);

            return [$login, $initialPassword, $this->provision($tenant, $login, false, $initialPassword)];
        }, 5);

        return ['tenant' => $linked, 'login' => $login, 'initial_password' => $initialPassword];
    }

    /** Legacy/advanced existing-user link foundation. */
    public function activate(Tenant $tenant, string $email): Tenant
    {
        $this->assertActivationReady($tenant);
        return $this->provision($tenant, Str::lower(trim($email)), true);
    }

    public function linkAndActivate(Tenant $tenant, User $user): Tenant
    {
        return $this->activate($tenant, $user->email);
    }

    /** @return array{login: string, initial_password: string} */
    public function resetPassword(Tenant $tenant): array
    {
        $this->assertTenantCompany($tenant, $this->companyContext->current()?->id ?? abort(403));
        if ($tenant->portal_access_status !== PortalAccessStatus::Active || ! $tenant->user) {
            throw ValidationException::withMessages(['portal' => 'Portal belum aktif atau akun belum terhubung.']);
        }
        $company = $this->companyContext->current() ?? abort(403);
        $temporaryPassword = $this->generateTemporaryPassword($company->code);

        DB::transaction(function () use ($tenant, $temporaryPassword): void {
            $user = User::query()->whereKey($tenant->user_id)->lockForUpdate()->firstOrFail();
            $user->forceFill([
                'password' => $temporaryPassword,
                'remember_token' => null,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
            }

            DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
                ->where('email', $user->email)->delete();
            $this->log($tenant, 'portal_password_reset', null, ['user_id' => $user->id]);
        });

        return ['login' => $tenant->user->email, 'initial_password' => $temporaryPassword];
    }

    public function deactivate(Tenant $tenant): Tenant
    {
        $this->assertTenantCompany($tenant, $this->companyContext->current()?->id ?? abort(403));
        return DB::transaction(function () use ($tenant) {
            $locked = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $old = ['portal_access_status' => $locked->portal_access_status?->value];
            $locked->forceFill(['portal_access_status' => PortalAccessStatus::Deactivated, 'portal_deactivated_at' => now()])->save();
            $this->log($locked, 'portal_access_deactivated', $old, ['portal_access_status' => 'deactivated']);
            return $locked->fresh(['user']);
        });
    }

    public function reactivate(Tenant $tenant): Tenant
    {
        $this->assertActivationReady($tenant);
        if (! $tenant->user) throw ValidationException::withMessages(['portal' => 'Akun portal belum terhubung.']);
        $this->assertUserCanLink($tenant, $tenant->user);
        return DB::transaction(function () use ($tenant) {
            $locked = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $this->assignSafeRole($locked->user, $locked->company_id);
            $locked->forceFill(['portal_access_status' => PortalAccessStatus::Active, 'portal_activated_at' => now(), 'portal_deactivated_at' => null])->save();
            $this->log($locked, 'portal_access_reactivated', ['portal_access_status' => 'deactivated'], ['portal_access_status' => 'active']);
            return $locked->fresh(['user']);
        });
    }

    private function provision(Tenant $tenant, string $email, bool $allowExisting, ?string $initialPassword = null): Tenant
    {
        $company = $this->companyContext->current() ?? abort(403);
        $result = DB::transaction(function () use ($tenant, $email, $company, $allowExisting, $initialPassword): Tenant {
            $lockedTenant = Tenant::query()->where('company_id', $company->id)->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $user = User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();
            if ($user && ! $allowExisting) throw ValidationException::withMessages(['portal' => 'Login internal mengalami collision. Silakan coba kembali.']);
            if ($user?->trashed()) throw ValidationException::withMessages(['email' => 'Email sudah digunakan oleh akun lain.']);
            if (! $user) {
                $user = User::create([
                    'name' => $lockedTenant->name,
                    'email' => $email,
                    'password' => $initialPassword ?? Str::password(64),
                    'is_active' => true,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            $this->assertUserCanLink($lockedTenant, $user);
            $this->assignSafeRole($user, $company->id);
            $old = $lockedTenant->only(['user_id', 'portal_access_status']);
            $lockedTenant->forceFill([
                'user_id' => $user->id, 'portal_access_status' => PortalAccessStatus::Active,
                'portal_activated_at' => now(), 'portal_deactivated_at' => null,
            ])->save();
            $this->log($lockedTenant, 'portal_account_linked', $old, ['user_id' => $user->id, 'portal_access_status' => 'active']);
            return $lockedTenant->fresh(['user', 'company']);
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        return $result;
    }

    private function generateTemporaryPassword(?string $companyCode): string
    {
        $prefix = strtoupper(preg_replace('/[^a-z0-9]/i', '', Str::ascii((string) $companyCode)) ?: 'KOS');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $random = '';

        for ($index = 0; $index < 8; $index++) {
            $random .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return Str::limit($prefix, 16, '').'-'.$random;
    }

    private function assertActivationReady(Tenant $tenant): void
    {
        $readiness = $this->readiness($tenant);
        if (! $readiness['feature_enabled']) throw ValidationException::withMessages(['portal' => 'Tenant Portal tidak tersedia pada paket Company ini.']);
        if (! $readiness['checks']['active_contract']) throw ValidationException::withMessages(['portal' => 'Penghuni belum memiliki kontrak aktif.']);
        if (! $readiness['checks']['billing_schedule']) throw ValidationException::withMessages(['portal' => 'Jadwal pembayaran belum lengkap.']);
        if (! $readiness['minimum_ready']) throw ValidationException::withMessages(['portal' => 'Data onboarding penghuni belum lengkap.']);
    }

    private function assertUserCanLink(Tenant $tenant, User $user): void
    {
        if (! $user->is_active) throw ValidationException::withMessages(['email' => 'Akun pengguna tidak aktif.']);
        if ($user->isPlatformSuperAdmin()) throw ValidationException::withMessages(['email' => 'Akun Platform Super Admin tidak dapat dijadikan akun penghuni.']);
        if ($user->companyMemberships()->where('status', 'active')->exists()) throw ValidationException::withMessages(['email' => 'Akun ini memiliki akses administrasi Company dan tidak dapat digunakan sebagai akun penghuni.']);
        if (Tenant::query()->where('user_id', $user->id)->whereKeyNot($tenant->id)->exists()) throw ValidationException::withMessages(['email' => 'Akun ini sudah terhubung dengan penghuni lain.']);
    }

    private function assignSafeRole(User $user, int $companyId): void
    {
        $permissions = Permission::query()->whereIn('name', TenantPortalPermissions::ALL)->get();
        if ($permissions->count() !== count(TenantPortalPermissions::ALL)) throw ValidationException::withMessages(['portal' => 'Template permission Tenant Portal belum lengkap.']);
        $role = Role::query()->firstOrCreate(['company_id' => $companyId, 'name' => TenantPortalPermissions::ROLE, 'guard_name' => 'web']);
        $role->syncPermissions($permissions);
        $previous = getPermissionsTeamId(); setPermissionsTeamId($companyId);
        try { $user->assignRole($role); } finally { setPermissionsTeamId($previous); }
    }

    private function assertTenantCompany(Tenant $tenant, int $companyId): void
    {
        if ($tenant->company_id !== $companyId) abort(404);
    }

    private function log(Tenant $tenant, string $action, ?array $old, array $new): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'action' => $action, 'module' => 'tenants', 'record_id' => $tenant->id,
            'old_values' => $old, 'new_values' => $new, 'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(), 'created_at' => now(),
        ]);
    }
}
