<?php

namespace App\Services;

use App\Enums\ContractExtensionStatus;
use App\Enums\ContractStatus;
use App\Models\ContractExtension;
use App\Models\RentalContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContractExtensionService
{
    public function __construct(private readonly CompanyContext $companyContext) {}
    private function query()
    {
        $companyId = $this->companyContext->current()?->id ?? abort(403);
        return ContractExtension::query()->whereHas('rentalContract.property', fn ($q) => $q->where('company_id', $companyId));
    }
    public function getAll(array $filters = [], int $perPage = 15)
    {
        $query = $this->query()->with([
            'rentalContract:id,contract_number,tenant_id,room_id',
            'rentalContract.tenant:id,name',
            'rentalContract.room:id,name',
            'createdBy:id,name',
        ]);

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->whereHas('rentalContract', function ($rc) use ($filters) {
                    $rc->where('contract_number', 'like', "%{$filters['search']}%");
                })->orWhere('notes', 'like', "%{$filters['search']}%");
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

    public function findById(int $id): ContractExtension
    {
        return $this->query()->with([
            'rentalContract.tenant',
            'rentalContract.room',
            'rentalContract.property',
            'createdBy',
            'updatedBy',
        ])->findOrFail($id);
    }

    public function getByContract(int $contractId)
    {
        return $this->query()->where('rental_contract_id', $contractId)
            ->with('createdBy:id,name')
            ->latest()
            ->get();
    }

    public function create(array $data): ContractExtension
    {
        return DB::transaction(function () use ($data) {
            $companyId = $this->companyContext->current()?->id ?? abort(403);
            $contract = RentalContract::whereHas('property', fn ($q) => $q->where('company_id', $companyId))->findOrFail($data['rental_contract_id']);

            if ($contract->end_date === null) {
                throw ValidationException::withMessages([
                    'rental_contract_id' => 'Kontrak bulanan berjalan tidak memerlukan perpanjangan. Akhiri melalui proses check-out.',
                ]);
            }

            if (!in_array($contract->status, [ContractStatus::Active, ContractStatus::Expiring])) {
                throw new \InvalidArgumentException('Hanya kontrak aktif atau expiring yang dapat diperpanjang.');
            }

            if ($data['new_end_date'] <= $data['previous_end_date']) {
                throw new \InvalidArgumentException('Tanggal akhir baru harus lebih besar dari tanggal akhir sebelumnya.');
            }

            $overlap = ContractExtension::where('rental_contract_id', $data['rental_contract_id'])
                ->where('status', ContractExtensionStatus::Approved)
                ->where(function ($q) use ($data) {
                    $q->whereBetween('new_end_date', [$data['previous_end_date'], $data['new_end_date']])
                      ->orWhereBetween('previous_end_date', [$data['previous_end_date'], $data['new_end_date']])
                      ->orWhere(function ($sub) use ($data) {
                          $sub->where('previous_end_date', '<=', $data['previous_end_date'])
                              ->where('new_end_date', '>=', $data['new_end_date']);
                      });
                })
                ->exists();

            if ($overlap) {
                throw new \InvalidArgumentException('Tanggal perpanjangan tumpang tindih dengan perpanjangan yang sudah ada.');
            }

            $data['status'] = ContractExtensionStatus::Pending;
            $data['created_by'] = auth()->id();

            return ContractExtension::create($data);
        });
    }

    public function update(int $id, array $data): ContractExtension
    {
        return DB::transaction(function () use ($id, $data) {
            $extension = $this->query()->findOrFail($id);

            if ($extension->status !== ContractExtensionStatus::Pending) {
                throw new \InvalidArgumentException('Hanya perpanjangan dengan status pending yang dapat diubah.');
            }

            $extension->update(array_merge($data, ['updated_by' => auth()->id()]));
            return $extension->fresh();
        });
    }

    public function approve(int $id): ContractExtension
    {
        return DB::transaction(function () use ($id) {
            $extension = $this->query()->findOrFail($id);

            if ($extension->status !== ContractExtensionStatus::Pending) {
                throw new \InvalidArgumentException('Hanya perpanjangan dengan status pending yang dapat disetujui.');
            }

            $extension->update([
                'status' => ContractExtensionStatus::Approved,
                'updated_by' => auth()->id(),
            ]);

            $contract = $extension->rentalContract;
            $contract->update([
                'end_date' => $extension->new_end_date,
                'rental_price' => $extension->new_price,
                'status' => ContractStatus::Extended,
            ]);

            return $extension->fresh();
        });
    }

    public function reject(int $id): ContractExtension
    {
        return DB::transaction(function () use ($id) {
            $extension = $this->query()->findOrFail($id);

            if ($extension->status !== ContractExtensionStatus::Pending) {
                throw new \InvalidArgumentException('Hanya perpanjangan dengan status pending yang dapat ditolak.');
            }

            $extension->update([
                'status' => ContractExtensionStatus::Rejected,
                'updated_by' => auth()->id(),
            ]);

            return $extension->fresh();
        });
    }

    public function cancel(int $id): ContractExtension
    {
        return DB::transaction(function () use ($id) {
            $extension = $this->query()->findOrFail($id);

            if ($extension->status !== ContractExtensionStatus::Pending) {
                throw new \InvalidArgumentException('Hanya perpanjangan dengan status pending yang dapat dibatalkan.');
            }

            $extension->update([
                'status' => ContractExtensionStatus::Cancelled,
                'updated_by' => auth()->id(),
            ]);

            return $extension->fresh();
        });
    }

    public function delete(int $id): void
    {
        $extension = $this->query()->findOrFail($id);
        $extension->delete();
    }

    public function getStatuses(): array
    {
        return collect(ContractExtensionStatus::cases())
            ->mapWithKeys(fn ($status) => [$status->value => $status->label()])
            ->toArray();
    }
}
