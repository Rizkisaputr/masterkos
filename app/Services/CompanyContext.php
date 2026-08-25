<?php

namespace App\Services;

use App\Enums\CompanyMembershipStatus;
use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Session\Store;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CompanyContext
{
    public const SESSION_KEY = 'current_company_id';

    private ?Company $currentCompany = null;

    public function __construct(private readonly Store $session) {}

    public function resolve(User $user): ?Company
    {
        if ($this->currentCompany) {
            return $this->currentCompany;
        }

        $companyId = $this->session->get(self::SESSION_KEY);

        if ($companyId) {
            $company = $this->accessibleQuery($user)->find($companyId);

            if ($company) {
                return $this->currentCompany = $company;
            }

            $this->session->forget(self::SESSION_KEY);
        }

        $company = $this->accessibleQuery($user)
            ->orderByDesc('company_users.is_default')
            ->orderBy('companies.name')
            ->first();

        if ($company) {
            $this->session->put(self::SESSION_KEY, $company->getKey());
        }

        return $this->currentCompany = $company;
    }

    public function set(User $user, Company|int $company): Company
    {
        $companyId = $company instanceof Company ? $company->getKey() : $company;
        $accessibleCompany = $this->accessibleQuery($user)->find($companyId);

        if (! $accessibleCompany) {
            throw new AccessDeniedHttpException('Anda tidak memiliki akses aktif ke perusahaan tersebut.');
        }

        $this->session->put(self::SESSION_KEY, $accessibleCompany->getKey());

        return $this->currentCompany = $accessibleCompany;
    }

    public function current(): ?Company
    {
        return $this->currentCompany;
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
        $this->currentCompany = null;
    }

    public function forgetResolved(): void
    {
        $this->currentCompany = null;
    }

    /** @return Collection<int, Company> */
    public function accessibleCompanies(User $user): Collection
    {
        return $this->accessibleQuery($user)->orderBy('companies.name')->get();
    }

    private function accessibleQuery(User $user)
    {
        return $user->companies()
            ->where('companies.status', CompanyStatus::Active->value)
            ->wherePivot('status', CompanyMembershipStatus::Active->value);
    }
}
