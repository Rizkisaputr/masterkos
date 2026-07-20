<?php

namespace App\Services;

use App\Enums\DepositStatus;
use App\Models\Deposit;
use Illuminate\Support\Facades\DB;

class DepositService
{
    public function getAll(array $filters = [], int $perPage = 15)
    {
        return Deposit::query()
            ->with(['tenant', 'rentalContract', 'room', 'paymentMethod'])
            ->when($filters['search'] ?? null, fn($q, $s) => $q->where(function($q) use ($s) {
                $q->where('deposit_number', 'like', "%{$s}%")
                  ->orWhereHas('tenant', fn($q) => $q->where('name', 'like', "%{$s}%"));
            }))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['sort_field'] ?? null, fn($q, $f) => $q->orderBy($f, $filters['sort_direction'] ?? 'asc'))
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): Deposit
    {
        return Deposit::with(['tenant', 'rentalContract', 'room', 'paymentMethod', 'createdBy'])->findOrFail($id);
    }

    public function create(array $data): Deposit
    {
        return DB::transaction(function () use ($data) {
            $data['deposit_number'] = $data['deposit_number'] ?? 'DEP-' . strtoupper(uniqid());
            return Deposit::create($data);
        });
    }

    public function update(int $id, array $data): Deposit
    {
        return DB::transaction(function () use ($id, $data) {
            $deposit = Deposit::findOrFail($id);
            $deposit->update($data);
            return $deposit->fresh();
        });
    }

    public function delete(int $id): void
    {
        Deposit::findOrFail($id)->delete();
    }

    public function refund(int $id, array $data): Deposit
    {
        return DB::transaction(function () use ($id, $data) {
            $deposit = Deposit::findOrFail($id);
            $deduction = $data['deduction_amount'] ?? 0;
            $refundAmount = $deposit->amount - $deduction;
            $deposit->update([
                'status' => DepositStatus::FullyRefunded,
                'deduction_amount' => $deduction,
                'refund_amount' => max(0, $refundAmount),
                'refund_date' => $data['refund_date'] ?? now(),
                'notes' => $data['notes'] ?? $deposit->notes,
            ]);
            return $deposit->fresh();
        });
    }

    public function getTenantDeposits(int $tenantId)
    {
        return Deposit::with(['room'])->where('tenant_id', $tenantId)->latest()->get();
    }
}
