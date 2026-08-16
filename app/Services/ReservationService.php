<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Room;
use App\Enums\RoomStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = Reservation::query()->with([
            'prospectiveTenant:id,name', 'property:id,name', 'room:id,code,name', 'createdBy:id,name'
        ]);
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('reservation_number', 'like', "%{$filters['search']}%");
            });
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Reservation
    {
        return Reservation::with(['prospectiveTenant', 'property', 'room', 'createdBy', 'rentalContract'])->findOrFail($id);
    }

    public function create(array $data): Reservation
    {
        return DB::transaction(function () use ($data) {
            $room = Room::query()->lockForUpdate()->findOrFail($data['room_id']);

            if ($room->status !== RoomStatus::Available || $room->property_id !== (int) $data['property_id']) {
                throw ValidationException::withMessages(['room_id' => 'Kamar tidak lagi tersedia.']);
            }

            $data['reservation_number'] = $data['reservation_number'] ?? 'RES-' . strtoupper(\Illuminate\Support\Str::random(8));
            $data['status'] = $data['status'] ?? 'waiting_payment';
            $reservation = Reservation::create($data);
            $room->update(['status' => RoomStatus::Reserved]);

            return $reservation;
        });
    }

    public function update(int $id, array $data): Reservation
    {
        $reservation = Reservation::findOrFail($id);
        $reservation->update($data);
        return $reservation->fresh();
    }

    public function delete(int $id): void
    {
        Reservation::findOrFail($id)->delete();
    }
}
