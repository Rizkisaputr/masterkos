<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreTenantRequest;
use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Services\TenantService;
use App\Services\PropertyService;
use App\Services\CompanyContext;
use App\Services\TenantPortalAccountService;
use App\Models\Room;
use App\Enums\RoomStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class TenantController extends Controller
{
    public function __construct(
        private TenantService $tenantService,
        private PropertyService $propertyService,
        private CompanyContext $companyContext,
        private TenantPortalAccountService $portalAccounts,
    ) {}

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
        $companyId = $this->companyContext->current()?->id ?? abort(403);

        return Inertia::render('Tenants/Create', [
            'properties' => $this->propertyService->getActiveList(),
            'rooms' => Room::query()->whereHas('property', fn ($query) => $query->where('company_id', $companyId))
                ->where('status', RoomStatus::Available->value)
                ->orderBy('code')->get(['id', 'property_id', 'code', 'name']),
        ]);
    }

    public function store(StoreTenantRequest $request)
    {
        $data = $request->validated();
        $tenant = $this->tenantService->create($data);

        return Redirect::to(route('rental-contracts.create', [
            'tenant_id' => $tenant->id,
            'property_id' => $data['property_id'],
            'room_id' => $data['room_id'],
            'onboarding' => 1,
        ]))->with('success', 'Data penghuni tersimpan. Lengkapi current agreement dan jadwal pembayaran.');
    }

    public function show(int $id)
    {
        if (! session()->has('portal_access')) {
            session()->forget('tenant_portal_print_fingerprint');
        }
        $tenant = $this->tenantService->findById($id);

        return Inertia::render('Tenants/Show', [
            'tenant' => $tenant,
            'onboarding' => $this->portalAccounts->readiness($tenant),
        ]);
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
