<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Floor;

class FloorService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->companyQuery()->with('building.property:id,name');
        if (! empty($filters['building_id'])) {
            $query->where('building_id', $filters['building_id']);
        }
        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('floor_number', $filters['search']);
            });
        }

        return $query->orderBy('floor_number')->paginate($perPage);
    }

    public function findById(int $id): Floor
    {
        return $this->companyQuery()->with(['building', 'rooms'])->findOrFail($id);
    }

    public function create(array $data): Floor
    {
        $this->buildingForCompany((int) $data['building_id']);

        return Floor::create($data);
    }

    public function update(int $id, array $data): Floor
    {
        $floor = $this->companyQuery()->findOrFail($id);
        $this->buildingForCompany((int) $data['building_id']);
        $floor->update($data);

        return $floor->fresh();
    }

    public function delete(int $id): void
    {
        $floor = $this->companyQuery()->findOrFail($id);
        $floor->delete();
    }

    public function getByBuilding(int $buildingId): array
    {
        $this->buildingForCompany($buildingId);

        return $this->companyQuery()->where('building_id', $buildingId)
            ->where('is_active', true)
            ->orderBy('floor_number')
            ->pluck('name', 'id')
            ->toArray();
    }

    private function companyQuery()
    {
        $companyId = $this->currentCompanyId();

        return Floor::query()->whereHas('building.property', fn ($query) => $query->where('company_id', $companyId));
    }

    private function buildingForCompany(int $buildingId)
    {
        $companyId = $this->currentCompanyId();

        return Building::query()
            ->whereHas('property', fn ($query) => $query->where('company_id', $companyId))
            ->findOrFail($buildingId);
    }

    private function currentCompanyId(): int
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Company context diperlukan.');

        return $company->getKey();
    }
}
