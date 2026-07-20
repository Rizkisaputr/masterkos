<?php

namespace App\Services;

use App\Enums\TenantStatus;
use App\Models\Tenant;

class TenantService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = Tenant::query()->with('user:id,name');
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('phone', 'like', "%{$filters['search']}%")
                  ->orWhere('identity_number', 'like', "%{$filters['search']}%");
            });
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Tenant
    {
        return Tenant::with(['user', 'tenantDocuments', 'rentalContracts.room'])->findOrFail($id);
    }

    public function create(array $data): Tenant
    {
        $data['tenant_number'] = $data['tenant_number'] ?? 'TNT-' . strtoupper(\Illuminate\Support\Str::random(8));
        $data['status'] = $data['status'] ?? TenantStatus::Incoming;
        return Tenant::create($data);
    }

    public function update(int $id, array $data): Tenant
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->update($data);
        return $tenant->fresh();
    }

    public function delete(int $id): void
    {
        Tenant::findOrFail($id)->delete();
    }

    public function getActiveList(): array
    {
        return Tenant::active()->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
