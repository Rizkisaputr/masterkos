<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Facility\StoreFacilityRequest;
use App\Http\Requests\Facility\UpdateFacilityRequest;
use App\Services\FacilityService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class FacilityController extends Controller
{
    public function __construct(private FacilityService $facilityService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'facility_type', 'is_active']);
        $facilities = $this->facilityService->getAll($filters, $request->input('per_page', 15));
        return Inertia::render('Facilities/Index', [
            'facilities' => $facilities,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        return Inertia::render('Facilities/Create');
    }

    public function store(StoreFacilityRequest $request)
    {
        $this->facilityService->create($request->validated());
        return Redirect::to(route('facilities.index'))->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $facility = $this->facilityService->findById($id);
        return Inertia::render('Facilities/Show', ['facility' => $facility]);
    }

    public function edit(int $id)
    {
        $facility = $this->facilityService->findById($id);
        return Inertia::render('Facilities/Edit', ['facility' => $facility]);
    }

    public function update(UpdateFacilityRequest $request, int $id)
    {
        $this->facilityService->update($id, $request->validated());
        return Redirect::to(route('facilities.index'))->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->facilityService->delete($id);
        return Redirect::back()->with('success', 'Fasilitas berhasil dihapus.');
    }
}
