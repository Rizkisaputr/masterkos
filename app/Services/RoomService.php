<?php

namespace App\Services;

use App\Enums\RoomStatus;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Support\Facades\Storage;

class RoomService
{
    public function __construct(private readonly CompanyContext $companyContext) {}

    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->companyQuery()->with([
            'property:id,name,code',
            'building:id,name,code',
            'floor:id,name,floor_number',
            'roomType:id,name,code',
        ]);

        if (! empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }
        if (! empty($filters['building_id'])) {
            $query->where('building_id', $filters['building_id']);
        }
        if (! empty($filters['floor_id'])) {
            $query->where('floor_id', $filters['floor_id']);
        }
        if (! empty($filters['room_type_id'])) {
            $query->where('room_type_id', $filters['room_type_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('code', 'like', "%{$filters['search']}%")
                    ->orWhere('room_number', 'like', "%{$filters['search']}%")
                    ->orWhere('name', 'like', "%{$filters['search']}%");
            });
        }
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): Room
    {
        return $this->companyQuery()->with([
            'property', 'building', 'floor', 'roomType.facilities',
            'roomFacilities', 'roomImages',
        ])->findOrFail($id);
    }

    public function create(array $data): Room
    {
        $this->validateHierarchy($data);
        $data['status'] = $data['status'] ?? RoomStatus::available;
        $room = Room::create($data);
        $this->syncImages($room, $data['images'] ?? []);

        return $room->fresh()->load('roomImages');
    }

    public function update(int $id, array $data): Room
    {
        $room = $this->companyQuery()->findOrFail($id);
        $this->validateHierarchy($data);
        $room->update($data);

        // Delete requested images
        if (! empty($data['delete_images'])) {
            $images = $room->roomImages()->whereIn('id', (array) $data['delete_images'])->get();
            foreach ($images as $img) {
                Storage::disk('public')->delete($img->image);
                $img->delete();
            }
        }

        $this->syncImages($room, $data['images'] ?? null);

        return $room->fresh()->load('roomImages');
    }

    protected function syncImages(Room $room, $images): void
    {
        if ($images === null) {
            return;
        }

        foreach ($images as $i => $img) {
            if (is_string($img)) {
                continue;
            }
            $path = $img->store('rooms', 'public');
            $room->roomImages()->create([
                'image' => $path,
                'caption' => $img->getClientOriginalName(),
                'is_primary' => $i === 0,
                'sort_order' => $i,
            ]);
        }
    }

    public function delete(int $id): void
    {
        $room = $this->companyQuery()->findOrFail($id);
        $room->delete();
    }

    public function getByBuilding(int $buildingId): array
    {
        $building = $this->buildingForCompany($buildingId);

        return $this->companyQuery()->where('building_id', $building->id)
            ->where('is_active', true)
            ->orderBy('room_number')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getActiveList(): array
    {
        return $this->companyQuery(false)->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getAvailableForSelect()
    {
        return $this->companyQuery()->where('is_active', true)
            ->where('status', \App\Enums\RoomStatus::Available)
            ->orderBy('code')->get(['id', 'property_id', 'code', 'name', 'current_price']);
    }

    public function getByFloor(int $floorId): array
    {
        $floor = $this->floorForCompany($floorId);

        return $this->companyQuery()->where('floor_id', $floor->id)
            ->where('is_active', true)
            ->orderBy('room_number')
            ->pluck('name', 'id')
            ->toArray();
    }

    private function validateHierarchy(array $data): void
    {
        $companyId = $this->currentCompanyId();
        $property = Property::query()->where('company_id', $companyId)->findOrFail($data['property_id']);
        $building = Building::query()->where('property_id', $property->id)->findOrFail($data['building_id']);
        Floor::query()->where('building_id', $building->id)->findOrFail($data['floor_id']);
        RoomType::query()->where('company_id', $companyId)->findOrFail($data['room_type_id']);
    }

    private function companyQuery(bool $required = true)
    {
        $company = $this->companyContext->current();
        abort_if($required && ! $company, 403, 'Company context diperlukan.');

        return Room::query()->when($company, fn ($query) => $query
            ->whereHas('property', fn ($propertyQuery) => $propertyQuery->where('company_id', $company->getKey())));
    }

    private function buildingForCompany(int $buildingId): Building
    {
        return Building::query()
            ->whereHas('property', fn ($query) => $query->where('company_id', $this->currentCompanyId()))
            ->findOrFail($buildingId);
    }

    private function floorForCompany(int $floorId): Floor
    {
        return Floor::query()
            ->whereHas('building.property', fn ($query) => $query->where('company_id', $this->currentCompanyId()))
            ->findOrFail($floorId);
    }

    private function currentCompanyId(): int
    {
        $company = $this->companyContext->current();
        abort_unless($company, 403, 'Company context diperlukan.');

        return $company->getKey();
    }
}
