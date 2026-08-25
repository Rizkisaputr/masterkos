<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\PortalAccessStatus;
use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CompanyPermissionTeamResolver;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TenantPortalContext
{
    private ?Tenant $currentTenant = null;

    private ?Company $currentCompany = null;

    public function __construct(private readonly EffectiveFeatureService $features) {}

    public function canAccess(User $user): bool
    {
        $tenant = $this->tenantFor($user);

        return $tenant !== null && $this->isEligible($tenant);
    }

    public function resolve(User $user): Tenant
    {
        $tenant = $this->tenantFor($user);

        if (! $tenant || ! $this->isEligible($tenant)) {
            throw new AccessDeniedHttpException('Akses Portal Penghuni tidak tersedia.');
        }

        $this->currentTenant = $tenant;
        $this->currentCompany = $tenant->company;
        setPermissionsTeamId($this->currentCompany->getKey());

        return $tenant;
    }

    public function currentTenant(): ?Tenant
    {
        return $this->currentTenant;
    }

    public function currentCompany(): ?Company
    {
        return $this->currentCompany;
    }

    public function clear(): void
    {
        $this->currentTenant = null;
        $this->currentCompany = null;
        setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
    }

    private function tenantFor(User $user): ?Tenant
    {
        return Tenant::query()
            ->with('company.planAssignment.plan.features')
            ->where('user_id', $user->getKey())
            ->first();
    }

    private function isEligible(Tenant $tenant): bool
    {
        return $tenant->portal_access_status === PortalAccessStatus::Active
            && $tenant->company?->status === CompanyStatus::Active
            && $this->features->getEnabledFeaturesFor($tenant->company)->contains('tenant_portal');
    }
}
