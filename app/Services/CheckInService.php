<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\Room;
use App\Enums\RoomStatus;
use App\Enums\ContractStatus;
use App\Enums\TenantStatus;
use App\Models\RentalContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckInService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query()
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return CheckIn::query()->whereHas('rentalContract.property', fn ($q) => $q->where('company_id', $companyId));
    }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query()->with(['tenant:id,name', 'room:id,code,name', 'rentalContract:id,contract_number', 'handledBy:id,name']);
        if (!empty($filters['search'])) {
            $query->whereHas('tenant', fn($q) => $q->where('name', 'like', "%{$filters['search']}%"));
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): CheckIn
    {
        return $this->query()->with(['tenant', 'room', 'rentalContract', 'handledBy', 'checkInItems'])->findOrFail($id);
    }

    public function create(array $data): CheckIn
    {
        return DB::transaction(function () use ($data) {
            $companyId = $this->companyContext->current()?->id ?? abort(403);
            $contract = RentalContract::query()->whereHas('property', fn ($q) => $q->where('company_id', $companyId))->lockForUpdate()->findOrFail($data['rental_contract_id']);

            if ($contract->status !== ContractStatus::Active || $contract->checkIn()->exists()) {
                throw ValidationException::withMessages(['rental_contract_id' => 'Kontrak tidak dapat diproses untuk check-in.']);
            }

            $checkIn = CheckIn::create([
                ...$data,
                'tenant_id' => $contract->tenant_id,
                'room_id' => $contract->room_id,
            ]);
            $contract->room()->update(['status' => RoomStatus::Occupied]);
            $contract->tenant()->update(['status' => TenantStatus::Active]);

            return $checkIn;
        });
    }

    public function update(int $id, array $data): CheckIn
    {
        $checkIn = $this->query()->findOrFail($id);
        $checkIn->update($data);
        return $checkIn->fresh();
    }

    public function delete(int $id): void
    {
        $this->query()->findOrFail($id)->delete();
    }
}
