<?php

namespace App\Services;

use App\Models\Announcement;
use Illuminate\Support\Facades\DB;

class AnnouncementService
{
    public function __construct(private readonly CompanyContext $companyContext){}
    private function query(){return Announcement::query()->where('company_id',$this->companyContext->current()?->id??abort(403));}
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
            ->with(['property', 'createdBy'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('content', 'like', "%{$s}%");
            }))
            ->when($filters['target_type'] ?? null, fn($q, $v) => $q->where('target_type', $v))
            ->when($filters['is_active'] ?? null, fn($q, $v) => $q->where('is_active', $v === 'true' || $v === true))
            ->when($filters['published_from'] ?? null, fn($q, $v) => $q->whereDate('published_at', '>=', $v))
            ->when($filters['published_to'] ?? null, fn($q, $v) => $q->whereDate('published_at', '<=', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Announcement
    {
        return $this->query()->with(['property', 'building', 'floor', 'room', 'tenant', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Announcement
    {
        return DB::transaction(function () use ($data) {
            $this->validateOwnership($data); $data['company_id']=$this->companyContext->current()?->id??abort(403);
            if (isset($data['published_at']) && !$data['published_at']) {
                $data['published_at'] = now();
            }
            return Announcement::create($data);
        });
    }

    public function update(int $id, array $data): Announcement
    {
        return DB::transaction(function () use ($id, $data) {
            $announcement = $this->query()->findOrFail($id); $this->validateOwnership($data);
            $announcement->update($data);
            return $announcement->fresh();
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    public function getActiveAnnouncements()
    {
        return $this->query()->with(['property', 'createdBy'])
            ->where('is_active', true)
            ->where(function($q) {
                $q->whereNull('expired_at')->orWhere('expired_at', '>=', now());
            })
            ->latest()
            ->get();
    }
    public function getOptions():array { $id=$this->companyContext->current()?->id??abort(403); return ['properties'=>\App\Models\Property::where('company_id',$id)->get(['id','name'])]; }
    private function validateOwnership(array $data):void { $id=$this->companyContext->current()?->id??abort(403); if(!empty($data['property_id'])) \App\Models\Property::where('company_id',$id)->findOrFail($data['property_id']); if(!empty($data['building_id'])) \App\Models\Building::whereHas('property',fn($q)=>$q->where('company_id',$id))->findOrFail($data['building_id']); if(!empty($data['floor_id'])) \App\Models\Floor::whereHas('building.property',fn($q)=>$q->where('company_id',$id))->findOrFail($data['floor_id']); if(!empty($data['room_id'])) \App\Models\Room::whereHas('property',fn($q)=>$q->where('company_id',$id))->findOrFail($data['room_id']); if(!empty($data['tenant_id'])) \App\Models\Tenant::where('company_id',$id)->findOrFail($data['tenant_id']); }
}
