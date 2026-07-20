<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreInventoryRequest;
use App\Http\Requests\Inventory\UpdateInventoryRequest;
use App\Models\Property;
use App\Models\Room;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'property_id', 'category', 'status', 'sort_field', 'sort_direction']);
        return Inertia::render('Inventories/Index', [
            'inventories' => $this->inventoryService->getAll($filters),
            'filters' => $filters,
            'properties' => Property::select('id', 'name')->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Inventories/Create', [
            'properties' => Property::select('id', 'name')->get(),
            'rooms' => Room::select('id', 'name')->get(),
        ]);
    }

    public function store(StoreInventoryRequest $request): RedirectResponse
    {
        $this->inventoryService->create($request->validated());
        return redirect()->route('inventories.index')->with('success', 'Barang inventaris berhasil ditambahkan.');
    }

    public function show(int $id): Response
    {
        return Inertia::render('Inventories/Show', [
            'inventory' => $this->inventoryService->findById($id),
        ]);
    }

    public function edit(int $id): Response
    {
        $inventory = $this->inventoryService->findById($id);
        return Inertia::render('Inventories/Edit', [
            'inventory' => $inventory,
            'properties' => Property::select('id', 'name')->get(),
            'rooms' => Room::select('id', 'name')->get(),
        ]);
    }

    public function update(UpdateInventoryRequest $request, int $id): RedirectResponse
    {
        $this->inventoryService->update($id, $request->validated());
        return redirect()->route('inventories.index')->with('success', 'Barang inventaris berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->inventoryService->delete($id);
        return redirect()->back()->with('success', 'Barang inventaris berhasil dihapus.');
    }
}
