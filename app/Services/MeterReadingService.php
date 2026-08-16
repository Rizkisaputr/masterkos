<?php

namespace App\Services;

use App\Models\MeterReading;
use Illuminate\Support\Facades\DB;

class MeterReadingService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return MeterReading::query()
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
        return MeterReading::with(['property', 'room', 'tenant', 'recordedBy'])->findOrFail($id);
    }

    public function create(array $data): MeterReading
    {
        return DB::transaction(function () use ($data) {
            $data = $this->calculate($data);
            $data['recorded_by'] = auth()->id();
            return MeterReading::create($data);
        });
    }

    public function update(int $id, array $data): MeterReading
    {
        return DB::transaction(function () use ($id, $data) {
            $reading = MeterReading::findOrFail($id);
            $reading->update($this->calculate($data));
            return $reading->fresh();
        });
    }

    public function delete(int $id): void
    {
        MeterReading::findOrFail($id)->delete();
    }

    private function calculate(array $data): array
    {
        $usage = (float) $data['current_reading'] - (float) $data['previous_reading'];
        $data['usage'] = $usage;
        $data['total_cost'] = $usage * (float) $data['rate'];
        return $data;
    }
}
