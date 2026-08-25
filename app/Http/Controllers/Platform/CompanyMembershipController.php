<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreCompanyMembershipRequest;
use App\Http\Requests\Platform\UpdateCompanyMembershipRequest;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Services\PlatformCompanyService;
use Illuminate\Http\RedirectResponse;

class CompanyMembershipController extends Controller
{
    public function __construct(private readonly PlatformCompanyService $companies) {}

    public function store(StoreCompanyMembershipRequest $request, Company $company): RedirectResponse
    {
        $this->companies->addMembership($company, $request->validated(), $request->user());
        return back()->with('success', 'Membership Company berhasil ditambahkan.');
    }

    public function update(UpdateCompanyMembershipRequest $request, Company $company, CompanyUser $membership): RedirectResponse
    {
        $this->companies->updateMembership($company, $membership, $request->validated());
        return back()->with('success', 'Membership Company berhasil diperbarui.');
    }
}
