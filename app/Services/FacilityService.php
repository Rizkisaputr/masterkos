<?php

namespace App\Services;

use App\Models\Facility;

class FacilityService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = Facility::query();
        if (!empty($filters['facility_type'])) {
            $query->where('facility_type', $filters['facility_type']);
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

    public function findById(int $id): Facility
    {
        return Facility::findOrFail($id);
    }

    public function create(array $data): Facility
    {
        return Facility::create($data);
    }

    public function update(int $id, array $data): Facility
    {
        $facility = Facility::findOrFail($id);
        $facility->update($data);
        return $facility->fresh();
    }

    public function delete(int $id): void
    {
        $facility = Facility::findOrFail($id);
        $facility->delete();
    }

    public function getActiveList(?string $type = null): array
    {
        $query = Facility::where('is_active', true);
        if ($type) {
            $query->where('facility_type', $type);
        }
        return $query->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
