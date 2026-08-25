<?php

namespace App\Http\Controllers;

use App\Http\Requests\Company\SwitchCompanyRequest;
use App\Services\CompanyContext;
use Illuminate\Http\RedirectResponse;

class CompanyContextController extends Controller
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function update(SwitchCompanyRequest $request): RedirectResponse
    {
        $company = $this->companyContext->set($request->user(), $request->integer('company_id'));

        return back()->with('success', "Perusahaan aktif diubah ke {$company->name}.");
    }
}
