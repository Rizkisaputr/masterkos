<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\Room;
use App\Enums\RoomStatus;

class CheckInService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = CheckIn::query()->with(['tenant:id,name', 'room:id,code,name', 'rentalContract:id,contract_number', 'handledBy:id,name']);
        if (!empty($filters['search'])) {
            $query->whereHas('tenant', fn($q) => $q->where('name', 'like', "%{$filters['search']}%"));
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): CheckIn
    {
        return CheckIn::with(['tenant', 'room', 'rentalContract', 'handledBy', 'checkInItems'])->findOrFail($id);
    }

    public function create(array $data): CheckIn
    {
        $checkIn = CheckIn::create($data);
        Room::where('id', $data['room_id'])->update(['status' => RoomStatus::Occupied]);
        return $checkIn;
    }

    public function update(int $id, array $data): CheckIn
    {
        $checkIn = CheckIn::findOrFail($id);
        $checkIn->update($data);
        return $checkIn->fresh();
    }

    public function delete(int $id): void
    {
        CheckIn::findOrFail($id)->delete();
    }
}
