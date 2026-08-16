<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationRequest;
use App\Services\ReservationService;
use App\Services\PropertyService;
use App\Services\RoomService;
use App\Models\ProspectiveTenant;
use App\Models\Room;
use App\Enums\RoomStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Redirect;

class ReservationController extends Controller
{
    public function __construct(
        private ReservationService $reservationService,
        private PropertyService $propertyService,
        private RoomService $roomService,
    ) {}

    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status', 'property_id']);
        $reservations = $this->reservationService->getAll($filters, $request->input('per_page', 15));
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('Reservations/Index', [
            'reservations' => $reservations,
            'filters' => $filters,
            'properties' => $properties,
        ]);
    }

    public function create()
    {
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('Reservations/Create', [
            'properties' => $properties,
            'prospectiveTenants' => ProspectiveTenant::query()->orderBy('name')->get(['id', 'name', 'property_id']),
            'rooms' => Room::query()->where('status', RoomStatus::Available)->orderBy('code')->get(['id', 'property_id', 'code', 'name']),
        ]);
    }

    public function store(StoreReservationRequest $request)
    {
        $this->reservationService->create([...$request->validated(), 'created_by' => auth()->id()]);

        return Redirect::to(route('reservations.index'))->with('success', 'Data berhasil ditambahkan.');
    }

    public function show(int $id)
    {
        $reservation = $this->reservationService->findById($id);

        return Inertia::render('Reservations/Show', ['reservation' => $reservation]);
    }

    public function edit(int $id)
    {
        $reservation = $this->reservationService->findById($id);
        $properties = $this->propertyService->getActiveList();

        return Inertia::render('Reservations/Edit', [
            'reservation' => $reservation,
            'properties' => $properties,
        ]);
    }

    public function update(UpdateReservationRequest $request, int $id)
    {
        $this->reservationService->update($id, $request->validated());

        return Redirect::to(route('reservations.index'))->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->reservationService->delete($id);

        return Redirect::back()->with('success', 'Data berhasil dihapus.');
    }
}
