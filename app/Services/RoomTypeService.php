<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\RoomType;
use Illuminate\Support\Str;

class RoomTypeService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->companyQuery()->withCount('rooms');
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

    public function findById(int $id): RoomType
    {
        return $this->companyQuery()->with('facilities')->findOrFail($id);
    }

    public function create(array $data): RoomType
    {
        $data['company_id'] = $this->currentCompanyId();
        $this->validateFacilities($data['facilities'] ?? []);
        $data['slug'] = Str::slug($data['name']);
        $roomType = RoomType::create($data);
        if (! empty($data['facilities'])) {
            $facilities = [];
            foreach ($data['facilities'] as $facility) {
                $facilities[$facility['id']] = [
                    'quantity' => $facility['quantity'] ?? 1,
                    'notes' => $facility['notes'] ?? null,
                ];
            }
            $roomType->facilities()->sync($facilities);
        }

        return $roomType->fresh()->load('facilities');
    }

    public function update(int $id, array $data): RoomType
    {
        $roomType = $this->companyQuery()->findOrFail($id);
        $this->validateFacilities($data['facilities'] ?? []);
        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        $roomType->update($data);
        if (isset($data['facilities'])) {
            $facilities = [];
            foreach ($data['facilities'] as $facility) {
                $facilities[$facility['id']] = [
                    'quantity' => $facility['quantity'] ?? 1,
                    'notes' => $facility['notes'] ?? null,
                ];
            }
            $roomType->facilities()->sync($facilities);
        }

        return $roomType->fresh()->load('facilities');
    }

    public function delete(int $id): void
    {
        $roomType = $this->companyQuery()->findOrFail($id);
        $roomType->delete();
    }

    public function getActiveList(): array
    {
        return $this->companyQuery(false)->where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray();
    }

    private function companyQuery(bool $required = true)
    {
        $company = $this->companyContext->current();
        abort_if($required && ! $company, 403, 'Company context diperlukan.');

        return RoomType::query()->when($company, fn ($query) => $query->where('company_id', $company->getKey()));
    }

    private function currentCompanyId(): int
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Company context diperlukan.');

        return $company->getKey();
    }

    private function validateFacilities(array $facilities): void
    {
        $ids = collect($facilities)->pluck('id')->filter()->unique();

        if ($ids->isEmpty()) {
            return;
        }

        $validCount = Facility::query()
            ->where('company_id', $this->currentCompanyId())
            ->whereIn('id', $ids)
            ->count();

        abort_unless($validCount === $ids->count(), 404);
    }
}
