<?php

namespace App\Services;

use App\Enums\RoomTransferStatus;
use App\Models\RoomTransfer;
use Illuminate\Support\Facades\DB;

class RoomTransferService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = RoomTransfer::query()
            ->with([
                'rentalContract:id,contract_number,tenant_id',
                'rentalContract.tenant:id,name',
                'fromRoom:id,name,code',
                'toRoom:id,name,code',
                'createdBy:id,name',
            ]);

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('reason', 'like', "%{$filters['search']}%")
                  ->orWhereHas('rentalContract', function ($rc) use ($filters) {
                      $rc->where('contract_number', 'like', "%{$filters['search']}%");
                  });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['rental_contract_id'])) {
            $query->where('rental_contract_id', $filters['rental_contract_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findById(int $id): RoomTransfer
    {
        return RoomTransfer::with([
            'tenant',
            'rentalContract.tenant',
            'rentalContract.room',
            'rentalContract.property',
            'fromRoom',
            'toRoom',
            'createdBy',
            'updatedBy',
            'approvedBy',
        ])->findOrFail($id);
    }

    public function getByContract(int $contractId)
    {
        return RoomTransfer::where('rental_contract_id', $contractId)
            ->with(['fromRoom:id,name,code', 'toRoom:id,name,code', 'createdBy:id,name'])
            ->latest()
            ->get();
    }

    public function create(array $data): RoomTransfer
    {
        return DB::transaction(function () use ($data) {
            if ($data['previous_room_id'] === $data['new_room_id']) {
                throw new \InvalidArgumentException('Kamar asal dan tujuan tidak boleh sama.');
            }

            $data['status'] = $data['status'] ?? RoomTransferStatus::Draft->value;
            $data['created_by'] = auth()->id();

            return RoomTransfer::create($data);
        });
    }

    public function update(int $id, array $data): RoomTransfer
    {
        return DB::transaction(function () use ($id, $data) {
            $transfer = RoomTransfer::findOrFail($id);

            if (in_array($transfer->status, [RoomTransferStatus::Completed, RoomTransferStatus::Cancelled])) {
                throw new \InvalidArgumentException('Hanya transfer dengan status draft atau pending yang dapat diubah.');
            }

            $transfer->update(array_merge($data, ['updated_by' => auth()->id()]));
            return $transfer->fresh();
        });
    }

    public function approve(int $id): RoomTransfer
    {
        return DB::transaction(function () use ($id) {
            $transfer = RoomTransfer::with('rentalContract')->findOrFail($id);

            if ($transfer->status !== RoomTransferStatus::Pending) {
                throw new \InvalidArgumentException('Hanya transfer dengan status pending yang dapat disetujui.');
            }

            $transfer->update([
                'status' => RoomTransferStatus::Completed,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'updated_by' => auth()->id(),
            ]);

            $transfer->rentalContract()->update([
                'room_id' => $transfer->new_room_id,
            ]);

            return $transfer->fresh();
        });
    }

    public function cancel(int $id): RoomTransfer
    {
        return DB::transaction(function () use ($id) {
            $transfer = RoomTransfer::findOrFail($id);

            if ($transfer->status !== RoomTransferStatus::Draft) {
                throw new \InvalidArgumentException('Hanya transfer dengan status draft yang dapat dibatalkan.');
            }

            $transfer->update([
                'status' => RoomTransferStatus::Cancelled,
                'updated_by' => auth()->id(),
            ]);

            return $transfer->fresh();
        });
    }

    public function delete(int $id): void
    {
        $transfer = RoomTransfer::findOrFail($id);
        $transfer->delete();
    }

    public function getStatuses(): array
    {
        return collect(RoomTransferStatus::cases())
            ->mapWithKeys(fn ($status) => [$status->value => $status->label()])
            ->toArray();
    }
}
