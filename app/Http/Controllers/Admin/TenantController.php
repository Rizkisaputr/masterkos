<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreTenantRequest;
use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class TenantController extends Controller
{
    public function __construct(private TenantService $tenantService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status']);
        $tenants = $this->tenantService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('Tenants/Index', [
            'tenants' => $tenants,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('Tenants/Create');
    }

    public function store(StoreTenantRequest $request)
    {
        $this->tenantService->create($request->validated());

        return Redirect::to(route('tenants.index'))->with('success', 'Penghuni berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $tenant = $this->tenantService->findById($id);

        return Inertia::render('Tenants/Show', ['tenant' => $tenant]);
    }

    public function edit(int $id)
    {
        $tenant = $this->tenantService->findById($id);

        return Inertia::render('Tenants/Edit', ['tenant' => $tenant]);
    }

    public function update(UpdateTenantRequest $request, int $id)
    {
        $this->tenantService->update($id, $request->validated());

        return Redirect::to(route('tenants.index'))->with('success', 'Penghuni berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->tenantService->delete($id);

        return Redirect::back()->with('success', 'Penghuni berhasil dihapus.');
    }
}
