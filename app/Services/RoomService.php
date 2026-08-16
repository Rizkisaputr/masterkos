<?php

namespace App\Services;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\RoomImage;
use Illuminate\Support\Facades\Storage;

class RoomService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = Room::query()->with([
            'property:id,name,code',
            'building:id,name,code',
            'floor:id,name,floor_number',
            'roomType:id,name,code',
        ]);

        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }
        if (!empty($filters['building_id'])) {
            $query->where('building_id', $filters['building_id']);
        }
        if (!empty($filters['floor_id'])) {
            $query->where('floor_id', $filters['floor_id']);
        }
        if (!empty($filters['room_type_id'])) {
            $query->where('room_type_id', $filters['room_type_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('code', 'like', "%{$filters['search']}%")
                  ->orWhere('room_number', 'like', "%{$filters['search']}%")
                  ->orWhere('name', 'like', "%{$filters['search']}%");
            });
        }
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Room
    {
        return Room::with([
            'property', 'building', 'floor', 'roomType.facilities',
            'roomFacilities', 'roomImages',
        ])->findOrFail($id);
    }

    public function create(array $data): Room
    {
        $data['status'] = $data['status'] ?? RoomStatus::available;
        $room = Room::create($data);
        $this->syncImages($room, $data['images'] ?? []);
        return $room->fresh()->load('roomImages');
    }

    public function update(int $id, array $data): Room
    {
        $room = Room::findOrFail($id);
        $room->update($data);

        // Delete requested images
        if (!empty($data['delete_images'])) {
            $images = RoomImage::whereIn('id', (array) $data['delete_images'])->get();
            foreach ($images as $img) {
                Storage::disk('public')->delete($img->image);
                $img->delete();
            }
        }

        $this->syncImages($room, $data['images'] ?? null);
        return $room->fresh()->load('roomImages');
    }

    protected function syncImages(Room $room, $images): void
    {
        if ($images === null) return;

        foreach ($images as $i => $img) {
            if (is_string($img)) continue;
            $path = $img->store('rooms', 'public');
            $room->roomImages()->create([
                'image' => $path,
                'caption' => $img->getClientOriginalName(),
                'is_primary' => $i === 0,
                'sort_order' => $i,
            ]);
        }
    }

    public function delete(int $id): void
    {
        $room = Room::findOrFail($id);
        $room->delete();
    }

    public function getByBuilding(int $buildingId): array
    {
        return Room::where('building_id', $buildingId)
            ->where('is_active', true)
            ->orderBy('room_number')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getActiveList(): array
    {
        return Room::where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getByFloor(int $floorId): array
    {
        return Room::where('floor_id', $floorId)
            ->where('is_active', true)
            ->orderBy('room_number')
            ->pluck('name', 'id')
            ->toArray();
    }
}
