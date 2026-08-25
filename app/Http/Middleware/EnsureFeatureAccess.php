<?php

namespace App\Http\Middleware;

use App\Enums\CompanyStatus;
use App\Services\CompanyContext;
use App\Services\EffectiveFeatureService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureAccess
{
    public function __construct(
        private readonly CompanyContext $companyContext,
        private readonly EffectiveFeatureService $features,
    ) {}

    public function handle(Request $request, Closure $next, string ...$featureKeys): Response
    {
        abort_unless($request->user(), 401);
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Pilih perusahaan aktif terlebih dahulu.');
        $company->refresh();
        abort_unless($company->status === CompanyStatus::Active, 403, 'Perusahaan tidak aktif.');
        $featureKey = $this->resolveFeatureKey($request, $featureKeys);
        abort_unless($featureKey && $this->features->hasFeature($featureKey), 403, 'Fitur tidak tersedia untuk perusahaan ini.');

        return $next($request);
    }

    private function resolveFeatureKey(Request $request, array $featureKeys): ?string
    {
        if (count($featureKeys) === 1) {
            return $featureKeys[0];
        }

        $settingFeature = [
            'business-profile' => 'company_profile',
            'payment-accounts' => 'payment_accounts',
            'contract-template' => 'contract_templates',
            'late-fee' => 'late_fee_settings',
        ][$request->route('group')] ?? null;

        return in_array($settingFeature, $featureKeys, true) ? $settingFeature : null;
    }
}
