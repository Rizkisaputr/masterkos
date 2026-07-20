<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomType\StoreRoomTypeRequest;
use App\Http\Requests\RoomType\UpdateRoomTypeRequest;
use App\Services\RoomTypeService;
use App\Services\FacilityService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class RoomTypeController extends Controller
{
    public function __construct(
        private RoomTypeService $roomTypeService,
        private FacilityService $facilityService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'is_active']);
        $roomTypes = $this->roomTypeService->getAll($filters, $request->input('per_page', 15));
        return Inertia::render('RoomTypes/Index', [
            'roomTypes' => $roomTypes,
            'filters' => $filters,
        ]);
    }

    public function create()
    {
        $facilities = $this->facilityService->getActiveList();
        return Inertia::render('RoomTypes/Create', ['facilities' => $facilities]);
    }

    public function store(StoreRoomTypeRequest $request)
    {
        $this->roomTypeService->create($request->validated());
        return Redirect::to(route('room-types.index'))->with('success', 'Tipe kamar berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $roomType = $this->roomTypeService->findById($id);
        return Inertia::render('RoomTypes/Show', ['roomType' => $roomType]);
    }

    public function edit(int $id)
    {
        $roomType = $this->roomTypeService->findById($id);
        $facilities = $this->facilityService->getActiveList();
        return Inertia::render('RoomTypes/Edit', [
            'roomType' => $roomType,
            'facilities' => $facilities,
        ]);
    }

    public function update(UpdateRoomTypeRequest $request, int $id)
    {
        $this->roomTypeService->update($id, $request->validated());
        return Redirect::to(route('room-types.index'))->with('success', 'Tipe kamar berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->roomTypeService->delete($id);
        return Redirect::back()->with('success', 'Tipe kamar berhasil dihapus.');
    }
}
