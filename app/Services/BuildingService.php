<?php

namespace App\Services;

use App\Models\Building;

class BuildingService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = Building::query()->with('property:id,name')->withCount('floors', 'rooms');

        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('code', 'like', "%{$filters['search']}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Building
    {
        return Building::with(['property', 'floors', 'rooms'])->findOrFail($id);
    }

    public function create(array $data): Building
    {
        return Building::create($data);
    }

    public function update(int $id, array $data): Building
    {
        $building = Building::findOrFail($id);
        $building->update($data);
        return $building->fresh();
    }

    public function delete(int $id): void
    {
        $building = Building::findOrFail($id);
        $building->delete();
    }

    public function getByProperty(int $propertyId): array
    {
        return Building::where('property_id', $propertyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }
}
