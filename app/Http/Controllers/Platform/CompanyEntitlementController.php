<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\AssignCompanyPlanRequest;
use App\Http\Requests\Platform\UpdateFeatureOverrideRequest;
use App\Models\Company;
use App\Models\Feature;
use App\Services\PlatformCompanyService;
use Illuminate\Http\RedirectResponse;

class CompanyEntitlementController extends Controller
{
    public function __construct(private readonly PlatformCompanyService $companies) {}

    public function assignPlan(AssignCompanyPlanRequest $request, Company $company): RedirectResponse
    {
        $this->companies->assignPlan($company, $request->validated(), $request->user());
        return back()->with('success', 'Plan Company berhasil diperbarui.');
    }

    public function updateOverride(UpdateFeatureOverrideRequest $request, Company $company): RedirectResponse
    {
        $this->companies->setOverride($company, $request->validated(), $request->user());
        return back()->with('success', 'Override feature berhasil diperbarui.');
    }

    public function destroyOverride(Company $company, Feature $feature): RedirectResponse
    {
        $this->companies->removeOverride($company, $feature);
        return back()->with('success', 'Override feature berhasil dihapus.');
    }
}
