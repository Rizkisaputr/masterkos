<?php

namespace App\Services;

use App\Models\Inventory;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(private readonly CompanyContext $companyContext){}
    private function query(){ $id=$this->companyContext->current()?->id??abort(403); return Inventory::query()->whereHas('property',fn($q)=>$q->where('company_id',$id)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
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
        return $this->query()->with(['property', 'room'])->findOrFail($id);
    }

    public function create(array $data): Inventory
    {
        return DB::transaction(function () use ($data) {
            $this->validateOwnership($data);
            return Inventory::create($data);
        });
    }

    public function update(int $id, array $data): Inventory
    {
        return DB::transaction(function () use ($id, $data) {
            $inventory = $this->query()->findOrFail($id); $this->validateOwnership($data);
            $inventory->update($data);
            return $inventory->fresh();
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }
    public function getOptions():array { $id=$this->companyContext->current()?->id??abort(403); return ['properties'=>\App\Models\Property::where('company_id',$id)->get(['id','name']),'rooms'=>\App\Models\Room::whereHas('property',fn($q)=>$q->where('company_id',$id))->get(['id','property_id','name'])]; }
    private function validateOwnership(array $data):void { $id=$this->companyContext->current()?->id??abort(403); \App\Models\Property::where('company_id',$id)->findOrFail($data['property_id']); if(!empty($data['room_id'])) \App\Models\Room::where('property_id',$data['property_id'])->findOrFail($data['room_id']); }
}
