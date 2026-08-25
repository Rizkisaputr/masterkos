<?php

namespace App\Services;

use App\Models\Facility;

class FacilityService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->companyQuery();
        if (! empty($filters['facility_type'])) {
            $query->where('facility_type', $filters['facility_type']);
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

    public function findById(int $id): Facility
    {
        return $this->companyQuery()->findOrFail($id);
    }

    public function create(array $data): Facility
    {
        $data['company_id'] = $this->currentCompanyId();

        return Facility::create($data);
    }

    public function update(int $id, array $data): Facility
    {
        $facility = $this->companyQuery()->findOrFail($id);
        $facility->update($data);

        return $facility->fresh();
    }

    public function delete(int $id): void
    {
        $facility = $this->companyQuery()->findOrFail($id);
        $facility->delete();
    }

    public function getActiveList(?string $type = null): array
    {
        $query = $this->companyQuery()->where('is_active', true);
        if ($type) {
            $query->where('facility_type', $type);
        }

        return $query->orderBy('name')->pluck('name', 'id')->toArray();
    }

    private function companyQuery()
    {
        return Facility::query()->where('company_id', $this->currentCompanyId());
    }

    private function currentCompanyId(): int
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Company context diperlukan.');

        return $company->getKey();
    }
}
