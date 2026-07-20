<?php

namespace App\Services;

use App\Models\RoomType;
use Illuminate\Support\Str;

class RoomTypeService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = RoomType::query()->withCount('rooms');
        if (!empty($filters['search'])) {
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
        return RoomType::with('facilities')->findOrFail($id);
    }

    public function create(array $data): RoomType
    {
        $data['slug'] = Str::slug($data['name']);
        $roomType = RoomType::create($data);
        if (!empty($data['facilities'])) {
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
        $roomType = RoomType::findOrFail($id);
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
        $roomType = RoomType::findOrFail($id);
        $roomType->delete();
    }

    public function getActiveList(): array
    {
        return RoomType::where('is_active', true)->orderBy('name')->pluck('name', 'id')->toArray();
    }
}
