<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Models\RentalContract;

class RentalContractService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = RentalContract::query()->with([
            'tenant:id,name', 'property:id,name', 'room:id,code,name',
            'createdBy:id,name', 'approvedBy:id,name'
        ]);
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('contract_number', 'like', "%{$filters['search']}%")
                  ->orWhereHas('tenant', fn($t) => $t->where('name', 'like', "%{$filters['search']}%"));
            });
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }
        if (!empty($filters['room_id'])) {
            $query->where('room_id', $filters['room_id']);
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): RentalContract
    {
        return RentalContract::with([
            'tenant', 'property', 'room', 'reservation',
            'createdBy', 'approvedBy', 'contractExtensions',
            'checkIn', 'checkOut', 'bills', 'deposits'
        ])->findOrFail($id);
    }

    public function create(array $data): RentalContract
    {
        $data['contract_number'] = $data['contract_number'] ?? 'CTR-' . strtoupper(\Illuminate\Support\Str::random(8));
        $data['status'] = $data['status'] ?? ContractStatus::Draft;
        return RentalContract::create($data);
    }

    public function update(int $id, array $data): RentalContract
    {
        $contract = RentalContract::findOrFail($id);
        $contract->update($data);
        return $contract->fresh();
    }

    public function delete(int $id): void
    {
        RentalContract::findOrFail($id)->delete();
    }

    public function getActiveList()
    {
        return RentalContract::query()
            ->whereIn('status', [ContractStatus::Active, ContractStatus::Expiring])
            ->with('tenant:id,name')
            ->orderBy('contract_number')
            ->get(['id', 'contract_number', 'tenant_id', 'end_date', 'rental_price']);
    }
}
