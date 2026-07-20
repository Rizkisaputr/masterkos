<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProspectiveTenant\StoreProspectiveTenantRequest;
use App\Http\Requests\ProspectiveTenant\UpdateProspectiveTenantRequest;
use App\Services\ProspectiveTenantService;
use App\Services\PropertyService;
use App\Services\RoomTypeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class ProspectiveTenantController extends Controller
{
    public function __construct(
        private ProspectiveTenantService $prospectiveTenantService,
        private PropertyService $propertyService,
        private RoomTypeService $roomTypeService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'property_id']);
        $prospects = $this->prospectiveTenantService->getAll($filters, $request->input('per_page', 15));
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('ProspectiveTenants/Index', [
            'prospects' => $prospects,
            'filters' => $filters,
            'properties' => $properties,
        ]);
    }

    public function create()
    {
        $properties = $this->propertyService->getActiveList();
        $roomTypes = $this->roomTypeService->getActiveList();

        return Inertia::render('ProspectiveTenants/Create', [
            'properties' => $properties,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function store(StoreProspectiveTenantRequest $request)
    {
        $this->prospectiveTenantService->create($request->validated());

        return Redirect::to(route('prospective-tenants.index'))->with('success', 'Calon penghuni berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $prospect = $this->prospectiveTenantService->findById($id);

        return Inertia::render('ProspectiveTenants/Show', ['prospect' => $prospect]);
    }

    public function edit(int $id)
    {
        $prospect = $this->prospectiveTenantService->findById($id);
        $properties = $this->propertyService->getActiveList();
        $roomTypes = $this->roomTypeService->getActiveList();

        return Inertia::render('ProspectiveTenants/Edit', [
            'prospect' => $prospect,
            'properties' => $properties,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function update(UpdateProspectiveTenantRequest $request, int $id)
    {
        $this->prospectiveTenantService->update($id, $request->validated());

        return Redirect::to(route('prospective-tenants.index'))->with('success', 'Calon penghuni berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->prospectiveTenantService->delete($id);

        return Redirect::back()->with('success', 'Calon penghuni berhasil dihapus.');
    }
}
