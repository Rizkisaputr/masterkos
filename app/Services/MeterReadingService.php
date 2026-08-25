<?php

namespace App\Services;

use App\Models\MeterReading;
use Illuminate\Support\Facades\DB;

class MeterReadingService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query(){ $id=$this->companyContext->current()?->id??abort(403); return MeterReading::query()->whereHas('property',fn($q)=>$q->where('company_id',$id)); }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return $this->query()
            ->with(['property:id,name', 'room:id,name,code', 'tenant:id,name', 'recordedBy:id,name'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('period', 'like', "%{$search}%")
                    ->orWhereHas('room', fn ($room) => $room->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                    ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', "%{$search}%"));
            }))
            ->when($filters['reading_type'] ?? null, fn ($query, $type) => $query->where('reading_type', $type))
            ->latest('reading_date')
            ->paginate($perPage);
    }

    public function findById(int $id): MeterReading
    {
        return $this->query()->with(['property', 'room', 'tenant', 'recordedBy'])->findOrFail($id);
    }

    public function create(array $data): MeterReading
    {
        return DB::transaction(function () use ($data) {
            $this->validateOwnership($data);
            $data = $this->calculate($data);
            $data['recorded_by'] = auth()->id();
            return MeterReading::create($data);
        });
    }

    public function update(int $id, array $data): MeterReading
    {
        return DB::transaction(function () use ($id, $data) {
            $reading = $this->query()->findOrFail($id); $this->validateOwnership($data);
            $reading->update($this->calculate($data));
            return $reading->fresh();
        });
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }

    private function calculate(array $data): array
    {
        $usage = (float) $data['current_reading'] - (float) $data['previous_reading'];
        $data['usage'] = $usage;
        $data['total_cost'] = $usage * (float) $data['rate'];
        return $data;
    }
    public function getOptions():array { $id=$this->companyContext->current()?->id??abort(403); return ['properties'=>\App\Models\Property::where('company_id',$id)->where('is_active',true)->get(['id','name']),'rooms'=>\App\Models\Room::whereHas('property',fn($q)=>$q->where('company_id',$id))->where('is_active',true)->get(['id','property_id','name','code']),'tenants'=>\App\Models\Tenant::where('company_id',$id)->get(['id','name'])]; }
    private function validateOwnership(array $data):void { $id=$this->companyContext->current()?->id??abort(403); $room=\App\Models\Room::whereHas('property',fn($q)=>$q->where('company_id',$id))->findOrFail($data['room_id']); if($room->property_id!=(int)$data['property_id']||!\App\Models\Tenant::where('company_id',$id)->whereKey($data['tenant_id'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['room_id'=>'Properti, kamar, dan penghuni tidak sesuai Company.']); }
}
