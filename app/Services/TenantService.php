<?php

namespace App\Services;

use App\Enums\TenantStatus;
use App\Models\Tenant;

class TenantService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    private function query()
    {
        return Tenant::query()->where('company_id', $this->companyContext->current()?->id ?? abort(403));
    }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query()->with('user:id,name');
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
        return $this->query()->with(['user', 'tenantDocuments', 'rentalContracts.room'])->findOrFail($id);
    }

    public function create(array $data): Tenant
    {
        unset($data['property_id'], $data['room_id']);
        $data['tenant_number'] = $data['tenant_number'] ?? 'TNT-' . strtoupper(\Illuminate\Support\Str::random(8));
        $data['status'] = $data['status'] ?? TenantStatus::Incoming;
        $data['company_id'] = $this->companyContext->current()?->id ?? abort(403);
        return Tenant::create($data);
    }

    public function update(int $id, array $data): Tenant
    {
        $tenant = $this->query()->findOrFail($id);
        $tenant->update($data);
        return $tenant->fresh();
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function getActiveList(): array
    {
        return $this->query()->active()->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
