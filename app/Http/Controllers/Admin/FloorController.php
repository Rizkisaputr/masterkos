<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Floor\StoreFloorRequest;
use App\Http\Requests\Floor\UpdateFloorRequest;
use App\Models\Floor;
use App\Services\BuildingService;
use App\Services\FloorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class FloorController extends Controller
{
    public function __construct(
        private FloorService $floorService,
        private BuildingService $buildingService,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Floor::class);
        $filters = $request->only(['search', 'building_id']);
        $floors = $this->floorService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('Floors/Index', [
            'floors' => $floors,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Floor::class);
        $buildings = $this->buildingService->getActiveList();

        return Inertia::render('Floors/Create', ['buildings' => $buildings]);
    }

    public function store(StoreFloorRequest $request)
    {
        $this->floorService->create($request->validated());

        return Redirect::to(route('floors.index'))->with('success', 'Lantai berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $floor = $this->floorService->findById($id);
        Gate::authorize('view', $floor);

        return Inertia::render('Floors/Show', ['floor' => $floor]);
    }

    public function edit(int $id)
    {
        $floor = $this->floorService->findById($id);
        Gate::authorize('update', $floor);
        $buildings = $this->buildingService->getActiveList();

        return Inertia::render('Floors/Edit', [
            'floor' => $floor,
            'buildings' => $buildings,
        ]);
    }

    public function update(UpdateFloorRequest $request, int $id)
    {
        Gate::authorize('update', $this->floorService->findById($id));
        $this->floorService->update($id, $request->validated());

        return Redirect::to(route('floors.index'))->with('success', 'Lantai berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('delete', $this->floorService->findById($id));
        $this->floorService->delete($id);

        return Redirect::back()->with('success', 'Lantai berhasil dihapus.');
    }
}
