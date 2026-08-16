<?php

namespace App\Services;

use App\Models\CheckOut;
use App\Models\Room;
use App\Enums\RoomStatus;
use App\Enums\ContractStatus;
use App\Enums\TenantStatus;
use App\Models\RentalContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckOutService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = CheckOut::query()->with(['tenant:id,name', 'room:id,code,name', 'rentalContract:id,contract_number', 'handledBy:id,name']);
        if (!empty($filters['search'])) {
            $query->whereHas('tenant', fn($q) => $q->where('name', 'like', "%{$filters['search']}%"));
        }
        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): CheckOut
    {
        return CheckOut::with(['tenant', 'room', 'rentalContract', 'handledBy', 'checkOutItems'])->findOrFail($id);
    }

    public function create(array $data): CheckOut
    {
        return DB::transaction(function () use ($data) {
            $contract = RentalContract::query()->lockForUpdate()->findOrFail($data['rental_contract_id']);

            if (!in_array($contract->status, [ContractStatus::Active, ContractStatus::Expiring], true)
                || !$contract->checkIn()->exists()
                || $contract->checkOut()->exists()) {
                throw ValidationException::withMessages(['rental_contract_id' => 'Kontrak tidak dapat diproses untuk check-out.']);
            }

            $checkOut = CheckOut::create([
                ...$data,
                'tenant_id' => $contract->tenant_id,
                'room_id' => $contract->room_id,
            ]);
            $contract->update(['status' => ContractStatus::Completed]);
            $contract->room()->update(['status' => RoomStatus::Available]);
            $contract->tenant()->update(['status' => TenantStatus::CheckedOut]);

            return $checkOut;
        });
    }

    public function update(int $id, array $data): CheckOut
    {
        $checkOut = CheckOut::findOrFail($id);
        $checkOut->update($data);
        return $checkOut->fresh();
    }

    public function delete(int $id): void
    {
        CheckOut::findOrFail($id)->delete();
    }
}
