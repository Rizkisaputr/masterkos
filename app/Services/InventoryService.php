<?php

namespace App\Services;

use App\Models\Inventory;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return Inventory::query()
            ->with(['property', 'room'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('code', 'like', "%{$s}%")
                  ->orWhere('name', 'like', "%{$s}%");
            }))
            ->when($filters['property_id'] ?? null, fn($q, $v) => $q->where('property_id', $v))
            ->when($filters['category'] ?? null, fn($q, $v) => $q->where('category', $v))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Inventory
    {
        return Inventory::with(['property', 'room'])->findOrFail($id);
    }

    public function create(array $data): Inventory
    {
        return DB::transaction(function () use ($data) {
            return Inventory::create($data);
        });
    }

    public function update(int $id, array $data): Inventory
    {
        return DB::transaction(function () use ($id, $data) {
            $inventory = Inventory::findOrFail($id);
            $inventory->update($data);
            return $inventory->fresh();
        });
    }

    public function delete(int $id): void
    {
        Inventory::findOrFail($id)->delete();
    }
}
