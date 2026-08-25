<?php

namespace App\Http\Middleware;

use App\Enums\CompanyMembershipStatus;
use App\Services\CompanyContext;
use App\Support\CompanyPermissionTeamResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireCompanyContext
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $company = $this->companyContext->resolve($request->user());

        if (! $company) {
            $hasActiveMembership = $request->user()->companyMemberships()
                ->where('status', CompanyMembershipStatus::Active->value)
                ->exists();

            abort_if($hasActiveMembership, 403, 'Pilih perusahaan aktif untuk melanjutkan.');

            if ($request->user()->isPlatformSuperAdmin()) {
                return redirect()->route('platform.companies.index');
            }

            $this->companyContext->clear();
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with(
                'error',
                'Akun tidak memiliki perusahaan aktif. Silakan masuk dengan akun yang memiliki akses perusahaan.',
            );
        }

        setPermissionsTeamId($company->getKey());

        try {
            return $next($request);
        } finally {
            setPermissionsTeamId(CompanyPermissionTeamResolver::PLATFORM_TEAM_ID);
            $this->companyContext->forgetResolved();
        }
    }
}
