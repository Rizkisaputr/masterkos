<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Floor\StoreFloorRequest;
use App\Http\Requests\Floor\UpdateFloorRequest;
use App\Services\FloorService;
use App\Services\BuildingService;
use App\Models\Building;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class FloorController extends Controller
{
    public function __construct(
        private FloorService $floorService,
        private BuildingService $buildingService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'building_id']);
        $floors = $this->floorService->getAll($filters, $request->input('per_page', 15));
        $buildings = $this->buildingService->getByProperty($request->input('property_id', 0));
        return Inertia::render('Floors/Index', [
            'floors' => $floors,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        $buildings = Building::where('is_active', true)->orderBy('name')->pluck('name', 'id');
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
        return Inertia::render('Floors/Show', ['floor' => $floor]);
    }

    public function edit(int $id)
    {
        $floor = $this->floorService->findById($id);
        $buildings = Building::where('is_active', true)->orderBy('name')->pluck('name', 'id');
        return Inertia::render('Floors/Edit', [
            'floor' => $floor,
            'buildings' => $buildings,
        ]);
    }

    public function update(UpdateFloorRequest $request, int $id)
    {
        $this->floorService->update($id, $request->validated());
        return Redirect::to(route('floors.index'))->with('success', 'Lantai berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->floorService->delete($id);
        return Redirect::back()->with('success', 'Lantai berhasil dihapus.');
    }
}
