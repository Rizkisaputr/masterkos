<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Models\Bill;

class ArrearService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return Bill::query()
            ->with(['tenant:id,name,tenant_number', 'property:id,name', 'room:id,name,code'])
            ->whereIn('status', [BillStatus::Unpaid, BillStatus::Partial, BillStatus::Overdue])
            ->where('remaining_amount', '>', 0)
            ->whereDate('due_date', '<', today())
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('bill_number', 'like', "%{$search}%")
                    ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('room', fn ($room) => $room->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            }))
            ->when($filters['property_id'] ?? null, fn ($query, $propertyId) => $query->where('property_id', $propertyId))
            ->orderBy('due_date')
            ->paginate($perPage);
    }

    public function summary(): array
    {
        $query = Bill::query()
            ->whereIn('status', [BillStatus::Unpaid, BillStatus::Partial, BillStatus::Overdue])
            ->where('remaining_amount', '>', 0)
            ->whereDate('due_date', '<', today());

        return [
            'count' => (clone $query)->count(),
            'total' => (float) (clone $query)->sum('remaining_amount'),
            'tenants' => (clone $query)->distinct()->count('tenant_id'),
        ];
    }
}
