<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Property;

class BuildingService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->companyQuery()->with('property:id,name')->withCount('floors', 'rooms');

        if (! empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }

        if (! empty($filters['search'])) {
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
        return $this->companyQuery()->with(['property', 'floors', 'rooms'])->findOrFail($id);
    }

    public function create(array $data): Building
    {
        $this->propertyForCompany((int) $data['property_id']);

        return Building::create($data);
    }

    public function update(int $id, array $data): Building
    {
        $building = $this->companyQuery()->findOrFail($id);
        $this->propertyForCompany((int) $data['property_id']);
        $building->update($data);

        return $building->fresh();
    }

    public function delete(int $id): void
    {
        $building = $this->companyQuery()->findOrFail($id);
        $building->delete();
    }

    public function getByProperty(int $propertyId): array
    {
        $this->propertyForCompany($propertyId);

        return $this->companyQuery()->where('property_id', $propertyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getActiveList(): array
    {
        return $this->companyQuery()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    private function companyQuery()
    {
        $companyId = $this->currentCompanyId();

        return Building::query()->whereHas('property', fn ($query) => $query->where('company_id', $companyId));
    }

    private function propertyForCompany(int $propertyId)
    {
        return Property::query()
            ->where('company_id', $this->currentCompanyId())
            ->findOrFail($propertyId);
    }

    private function currentCompanyId(): int
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Company context diperlukan.');

        return $company->getKey();
    }
}
