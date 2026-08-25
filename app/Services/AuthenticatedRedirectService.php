<?php

namespace App\Services;

use App\Enums\CompanyMembershipStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class AuthenticatedRedirectService
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly TenantPortalContext $tenantPortalContext,
    ) {}

    public function redirect(User $user): RedirectResponse
    {
        if ($user->isPlatformSuperAdmin()) {
            $this->companyContext->resolve($user);
            return redirect()->route('platform.companies.index');
        }

        $hasCompanyMembership = $user->companyMemberships()
            ->where('status', CompanyMembershipStatus::Active->value)
            ->whereHas('company', fn ($query) => $query->where('status', 'active'))->exists();
        if ($hasCompanyMembership) {
            $this->companyContext->resolve($user);
            return redirect()->route('dashboard');
        }

        if ($this->tenantPortalContext->canAccess($user)) {
            return redirect()->route('tenant-portal.dashboard');
        }

        return redirect()->route('dashboard');
    }
}
