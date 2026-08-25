<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Property\StorePropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class PropertyController extends Controller
{
    public function __construct(private PropertyService $propertyService) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Property::class);
        $filters = $request->only(['search', 'is_active']);
        $properties = $this->propertyService->getAll($filters, $request->input('per_page', 15));

        return Inertia::render('Properties/Index', [
            'properties' => $properties,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Property::class);

        return Inertia::render('Properties/Create');
    }

    public function store(StorePropertyRequest $request)
    {
        $this->propertyService->create($request->validated());

        return Redirect::to(route('properties.index'))->with('success', 'Properti berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $property = $this->propertyService->findById($id);
        Gate::authorize('view', $property);

        return Inertia::render('Properties/Show', ['property' => $property]);
    }

    public function edit(int $id)
    {
        $property = $this->propertyService->findById($id);
        Gate::authorize('update', $property);

        return Inertia::render('Properties/Edit', ['property' => $property]);
    }

    public function update(UpdatePropertyRequest $request, int $id)
    {
        Gate::authorize('update', $this->propertyService->findById($id));
        $this->propertyService->update($id, $request->validated());

        return Redirect::to(route('properties.index'))->with('success', 'Properti berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('delete', $this->propertyService->findById($id));
        $this->propertyService->delete($id);

        return Redirect::back()->with('success', 'Properti berhasil dihapus.');
    }
}
