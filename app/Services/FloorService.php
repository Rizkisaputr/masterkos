<?php

namespace App\Services;

use App\Models\Floor;

class FloorService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = Floor::query()->with('building.property:id,name');
        if (!empty($filters['building_id'])) {
            $query->where('building_id', $filters['building_id']);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('floor_number', $filters['search']);
            });
        }
        return $query->orderBy('floor_number')->paginate($perPage);
    }

    public function findById(int $id): Floor
    {
        return Floor::with(['building', 'rooms'])->findOrFail($id);
    }

    public function create(array $data): Floor
    {
        return Floor::create($data);
    }

    public function update(int $id, array $data): Floor
    {
        $floor = Floor::findOrFail($id);
        $floor->update($data);
        return $floor->fresh();
    }

    public function delete(int $id): void
    {
        $floor = Floor::findOrFail($id);
        $floor->delete();
    }

    public function getByBuilding(int $buildingId): array
    {
        return Floor::where('building_id', $buildingId)
            ->where('is_active', true)
            ->orderBy('floor_number')
            ->pluck('name', 'id')
            ->toArray();
    }
}
