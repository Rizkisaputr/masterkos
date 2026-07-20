<?php

namespace App\Services;

use App\Models\CheckOut;
use App\Models\Room;
use App\Enums\RoomStatus;

class CheckOutService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = CheckOut::query()->with(['tenant:id,name', 'room:id,code,name', 'rentalContract:id,contract_number', 'handledBy:id,name']);
        if (!empty($filters['search'])) {
            $query->whereHas('tenant', fn($q) => $q->where('name', 'like', "%{$filters['search']}%"));
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): CheckOut
    {
        return CheckOut::with(['tenant', 'room', 'rentalContract', 'handledBy', 'checkOutItems'])->findOrFail($id);
    }

    public function create(array $data): CheckOut
    {
        $checkOut = CheckOut::create($data);
        Room::where('id', $data['room_id'])->update(['status' => RoomStatus::Available]);
        return $checkOut;
    }

    public function update(int $id, array $data): CheckOut
    {
        $checkOut = CheckOut::findOrFail($id);
        $checkOut->update($data);
        return $checkOut->fresh();
    }

    public function delete(int $id): void
    {
        CheckOut::findOrFail($id)->delete();
    }
}
