<?php

namespace App\Services;

use App\Models\Property;
use Illuminate\Support\Str;

class PropertyService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = Property::query()->withCount('buildings', 'rooms');

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('code', 'like', "%{$filters['search']}%")
                  ->orWhere('city', 'like', "%{$filters['search']}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Property
    {
        return Property::with(['buildings.floors', 'rooms'])->findOrFail($id);
    }

    public function create(array $data): Property
    {
        $data['slug'] = Str::slug($data['name']);
        return Property::create($data);
    }

    public function update(int $id, array $data): Property
    {
        $property = Property::findOrFail($id);
        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        $property->update($data);
        return $property->fresh();
    }

    public function delete(int $id): void
    {
        $property = Property::findOrFail($id);
        $property->delete();
    }

    public function getActiveList(): array
    {
        return Property::active()->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
