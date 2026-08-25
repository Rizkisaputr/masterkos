<?php

namespace App\Services;

use App\Models\BoardingRule;
use Illuminate\Support\Facades\DB;

class BoardingRuleService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    private function query()
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return BoardingRule::query()->whereHas('property', fn ($query) => $query->where('company_id', $companyId));
    }

    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
            ->with(['property:id,name', 'createdBy:id,name'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")->orWhere('content', 'like', "%{$search}%");
            }))
            ->when($filters['property_id'] ?? null, fn ($query, $propertyId) => $query->where('property_id', $propertyId))
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', fn ($query) => $query->where('is_active', $filters['is_active']))
            ->latest()->paginate($perPage);
    }

    public function findById(int $id): BoardingRule
    {
        return $this->query()->with(['property', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): BoardingRule
    {
        return DB::transaction(function () use ($data) {
            $companyId = $this->companyContext->current()?->id ?? abort(403);
            abort_unless(\App\Models\Property::where('company_id', $companyId)->whereKey($data['property_id'])->exists(), 422);
            $data['created_by'] = auth()->id();
            return BoardingRule::create($data);
        });
    }

    public function update(int $id, array $data): BoardingRule
    {
        return DB::transaction(function () use ($id, $data) {
            $companyId = $this->companyContext->current()?->id ?? abort(403);
            abort_unless(\App\Models\Property::where('company_id', $companyId)->whereKey($data['property_id'])->exists(), 422);
            $rule = $this->query()->findOrFail($id);
            $rule->update($data);
            return $rule->fresh();
        });
    }

    public function delete(int $id): void { $this->query()->findOrFail($id)->delete(); }
}
