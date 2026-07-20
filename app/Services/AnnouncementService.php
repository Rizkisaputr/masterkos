<?php

namespace App\Services;

use App\Models\Announcement;
use Illuminate\Support\Facades\DB;

class AnnouncementService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return Announcement::query()
            ->with(['property', 'createdBy'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('content', 'like', "%{$s}%");
            }))
            ->when($filters['target_type'] ?? null, fn($q, $v) => $q->where('target_type', $v))
            ->when($filters['is_active'] ?? null, fn($q, $v) => $q->where('is_active', $v === 'true' || $v === true))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Announcement
    {
        return Announcement::with(['property', 'building', 'floor', 'room', 'tenant', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Announcement
    {
        return DB::transaction(function () use ($data) {
            if (isset($data['published_at']) && !$data['published_at']) {
                $data['published_at'] = now();
            }
            return Announcement::create($data);
        });
    }

    public function update(int $id, array $data): Announcement
    {
        return DB::transaction(function () use ($id, $data) {
            $announcement = Announcement::findOrFail($id);
            $announcement->update($data);
            return $announcement->fresh();
        });
    }

    public function delete(int $id): void
    {
        Announcement::findOrFail($id)->delete();
    }

    public function getActiveAnnouncements()
    {
        return Announcement::with(['property', 'createdBy'])
            ->where('is_active', true)
            ->where(function($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>=', now());
            })
            ->latest()
            ->get();
    }
}
