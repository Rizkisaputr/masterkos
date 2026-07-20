<?php

namespace App\Services;

use App\Models\MaintenanceRequest;
use App\Notifications\MaintenanceStatusNotification;
use Illuminate\Support\Facades\DB;

class MaintenanceRequestService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return MaintenanceRequest::query()
            ->with(['property', 'room', 'tenant', 'assignedTo', 'createdBy'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('request_number', 'like', "%{$s}%")
                  ->orWhere('title', 'like', "%{$s}%");
            }))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['priority'] ?? null, fn($q, $v) => $q->where('priority', $v))
            ->when($filters['property_id'] ?? null, fn($q, $v) => $q->where('property_id', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): MaintenanceRequest
    {
        return MaintenanceRequest::with(['property', 'room', 'tenant', 'assignedTo', 'createdBy', 'maintenanceAttachments'])->findOrFail($id);
    }

    public function create(array $data): MaintenanceRequest
    {
        return DB::transaction(function () use ($data) {
            $data['request_number'] = $data['request_number'] ?? 'MTN-' . strtoupper(uniqid());
            $data['reported_at'] = $data['reported_at'] ?? now();
            return MaintenanceRequest::create($data);
        });
    }

    public function update(int $id, array $data): MaintenanceRequest
    {
        return DB::transaction(function () use ($id, $data) {
            $request = MaintenanceRequest::findOrFail($id);
            $oldStatus = $request->status;
            $request->update($data);
            $request = $request->fresh();

            // Notify if status changed
            if ($oldStatus !== $request->status) {
                $users = \App\Models\User::role(['superadmin', 'owner', 'admin'])->where('is_active', true)->get();
                foreach ($users as $user) {
                    $user->notify(new MaintenanceStatusNotification($request));
                }

                // Notify the tenant who reported
                if ($request->tenant?->user) {
                    $request->tenant->user->notify(new MaintenanceStatusNotification($request));
                }
            }

            return $request;
        });
    }

    public function delete(int $id): void
    {
        MaintenanceRequest::findOrFail($id)->delete();
    }

    public function getStats(): array
    {
        return [
            'total' => MaintenanceRequest::count(),
            'open' => MaintenanceRequest::whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
            'completed' => MaintenanceRequest::where('status', 'completed')->count(),
            'urgent' => MaintenanceRequest::where('priority', 'urgent')->whereIn('status', ['reported', 'scheduled', 'in_progress', 'waiting_material'])->count(),
        ];
    }
}
