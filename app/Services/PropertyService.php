<?php

namespace App\Services;

use App\Models\Property;
use Illuminate\Support\Str;

class PropertyService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->companyQuery()->withCount('buildings', 'rooms');

        if (! empty($filters['search'])) {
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
        return $this->companyQuery()->with(['buildings.floors', 'rooms'])->findOrFail($id);
    }

    public function create(array $data): Property
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Company context diperlukan untuk membuat properti.');

        unset($data['company_id']);
        $data['company_id'] = $company->getKey();
        $data['slug'] = Str::slug($data['name']);

        return Property::create($data);
    }

    public function update(int $id, array $data): Property
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Company context diperlukan untuk memperbarui properti.');

        $property = $this->companyQuery()->findOrFail($id);
        unset($data['company_id']);
        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        $property->update($data);

        return $property->fresh();
    }

    public function delete(int $id): void
    {
        $property = $this->companyQuery()->findOrFail($id);
        $property->delete();
    }

    public function getActiveList(): array
    {
        return $this->companyQuery(false)->active()->orderBy('name')->pluck('name', 'id')->toArray();
    }

    private function companyQuery(bool $required = true)
    {
        $company = $this->companyContext->current();
        abort_if($required && ! $company, 403, 'Company context diperlukan.');

        return Property::query()->when($company, fn ($query) => $query->where('company_id', $company->getKey()));
    }
}
