<?php

namespace App\Services;

use App\Models\ProspectiveTenant;

class ProspectiveTenantService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = ProspectiveTenant::query()->with('property:id,name', 'roomType:id,name');
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('phone', 'like', "%{$filters['search']}%")
                  ->orWhere('email', 'like', "%{$filters['search']}%");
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

    public function findById(int $id): ProspectiveTenant
    {
        return ProspectiveTenant::with(['property', 'roomType', 'reservation'])->findOrFail($id);
    }

    public function create(array $data): ProspectiveTenant
    {
        $data['status'] = $data['status'] ?? 'new';
        return ProspectiveTenant::create($data);
    }

    public function update(int $id, array $data): ProspectiveTenant
    {
        $prospect = ProspectiveTenant::findOrFail($id);
        $prospect->update($data);
        return $prospect->fresh();
    }

    public function delete(int $id): void
    {
        ProspectiveTenant::findOrFail($id)->delete();
    }
}
