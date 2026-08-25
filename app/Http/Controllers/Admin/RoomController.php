<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Room\StoreRoomRequest;
use App\Http\Requests\Room\UpdateRoomRequest;
use App\Models\Room;
use App\Services\BuildingService;
use App\Services\FloorService;
use App\Services\PropertyService;
use App\Services\RoomService;
use App\Services\RoomTypeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class RoomController extends Controller
{
    public function __construct(
        private RoomService $roomService,
        private PropertyService $propertyService,
        private BuildingService $buildingService,
        private FloorService $floorService,
        private RoomTypeService $roomTypeService,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Room::class);
        $filters = $request->only(['search', 'property_id', 'building_id', 'floor_id', 'room_type_id', 'status', 'is_active']);
        $rooms = $this->roomService->getAll($filters, $request->input('per_page', 15));
        $properties = $this->propertyService->getActiveList();
        $roomTypes = $this->roomTypeService->getActiveList();

        return Inertia::render('Rooms/Index', [
            'rooms' => $rooms,
            'filters' => $filters,
            'properties' => $properties,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', Room::class);
        $properties = $this->propertyService->getActiveList();
        $roomTypes = $this->roomTypeService->getActiveList();

        return Inertia::render('Rooms/Create', [
            'properties' => $properties,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function store(StoreRoomRequest $request)
    {
        $data = $request->validated();
        $data['images'] = $request->file('images', []);
        $this->roomService->create($data);

        return Redirect::to(route('rooms.index'))->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $room = $this->roomService->findById($id);
        Gate::authorize('view', $room);

        return Inertia::render('Rooms/Show', ['room' => $room]);
    }

    public function edit(int $id)
    {
        $room = $this->roomService->findById($id);
        Gate::authorize('update', $room);
        $properties = $this->propertyService->getActiveList();
        $buildings = $room->property_id ? $this->buildingService->getByProperty($room->property_id) : [];
        $floors = $room->building_id ? $this->floorService->getByBuilding($room->building_id) : [];
        $roomTypes = $this->roomTypeService->getActiveList();

        return Inertia::render('Rooms/Edit', [
            'room' => $room,
            'properties' => $properties,
            'buildings' => $buildings,
            'floors' => $floors,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function update(UpdateRoomRequest $request, int $id)
    {
        Gate::authorize('update', $this->roomService->findById($id));
        $data = $request->validated();
        $data['images'] = $request->file('images');
        $data['delete_images'] = $request->input('delete_images', []);
        $this->roomService->update($id, $data);

        return Redirect::to(route('rooms.index'))->with('success', 'Kamar berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('delete', $this->roomService->findById($id));
        $this->roomService->delete($id);

        return Redirect::back()->with('success', 'Kamar berhasil dihapus.');
    }
}
