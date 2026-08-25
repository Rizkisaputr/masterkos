<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Building\StoreBuildingRequest;
use App\Http\Requests\Building\UpdateBuildingRequest;
use App\Models\Building;
use App\Services\BuildingService;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class BuildingController extends Controller
{
    public function __construct(
        private BuildingService $buildingService,
        private PropertyService $propertyService,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Building::class);
        $filters = $request->only(['search', 'property_id', 'is_active']);
        $buildings = $this->buildingService->getAll($filters, $request->input('per_page', 15));
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('Buildings/Index', [
            'buildings' => $buildings,
            'filters' => $filters,
            'properties' => $properties,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Building::class);
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('Buildings/Create', ['properties' => $properties]);
    }

    public function store(StoreBuildingRequest $request)
    {
        $this->buildingService->create($request->validated());

        return Redirect::to(route('buildings.index'))->with('success', 'Bangunan berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $building = $this->buildingService->findById($id);
        Gate::authorize('view', $building);

        return Inertia::render('Buildings/Show', ['building' => $building]);
    }

    public function edit(int $id)
    {
        $building = $this->buildingService->findById($id);
        Gate::authorize('update', $building);
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('Buildings/Edit', [
            'building' => $building,
            'properties' => $properties,
        ]);
    }

    public function update(UpdateBuildingRequest $request, int $id)
    {
        Gate::authorize('update', $this->buildingService->findById($id));
        $this->buildingService->update($id, $request->validated());

        return Redirect::to(route('buildings.index'))->with('success', 'Bangunan berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('delete', $this->buildingService->findById($id));
        $this->buildingService->delete($id);

        return Redirect::back()->with('success', 'Bangunan berhasil dihapus.');
    }
}
