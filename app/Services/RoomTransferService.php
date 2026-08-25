<?php

namespace App\Services;

use App\Enums\RoomTransferStatus;
use App\Models\RoomTransfer;
use Illuminate\Support\Facades\DB;

class RoomTransferService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query()
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return RoomTransfer::query()->whereHas('rentalContract.property', fn ($q) => $q->where('company_id', $companyId));
    }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query()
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
        return $this->query()->with([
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
        return $this->query()->where('rental_contract_id', $contractId)
            ->with(['fromRoom:id,name,code', 'toRoom:id,name,code', 'createdBy:id,name'])
            ->latest()
            ->get();
    }

    public function create(array $data): RoomTransfer
    {
        return DB::transaction(function () use ($data) {
            $companyId = $this->companyContext->current()?->id ?? abort(403);
            $contract = \App\Models\RentalContract::whereHas('property', fn ($q) => $q->where('company_id', $companyId))->lockForUpdate()->findOrFail($data['rental_contract_id']);
            if ((int) $data['tenant_id'] !== $contract->tenant_id || (int) $data['previous_room_id'] !== $contract->room_id) {
                throw \Illuminate\Validation\ValidationException::withMessages(['rental_contract_id' => 'Kontrak, penghuni, dan kamar asal tidak sesuai.']);
            }
            $destination = \App\Models\Room::whereHas('property', fn ($q) => $q->where('company_id', $companyId))->lockForUpdate()->findOrFail($data['new_room_id']);
            if ($destination->status !== \App\Enums\RoomStatus::Available) {
                throw \Illuminate\Validation\ValidationException::withMessages(['new_room_id' => 'Kamar tujuan tidak tersedia.']);
            }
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
            $transfer = $this->query()->findOrFail($id);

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
            $transfer = $this->query()->with('rentalContract')->lockForUpdate()->findOrFail($id);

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
            \App\Models\Room::whereKey($transfer->previous_room_id)->update(['status' => \App\Enums\RoomStatus::Available]);
            \App\Models\Room::whereKey($transfer->new_room_id)->update(['status' => \App\Enums\RoomStatus::Occupied]);

            return $transfer->fresh();
        });
    }

    public function cancel(int $id): RoomTransfer
    {
        return DB::transaction(function () use ($id) {
            $transfer = $this->query()->findOrFail($id);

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
        $transfer = $this->query()->findOrFail($id);
        $transfer->delete();
    }

    public function getStatuses(): array
    {
        return collect(RoomTransferStatus::cases())
            ->mapWithKeys(fn ($status) => [$status->value => $status->label()])
            ->toArray();
    }
}
